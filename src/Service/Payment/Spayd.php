<?php

declare(strict_types=1);

namespace App\Service\Payment;

use function Symfony\Component\String\u;

/**
 * Czech „QR Platba“ payload (Short Payment Descriptor), https://qr-platba.cz/pro-vyvojare/specifikace-formatu/.
 * The payload stays ASCII: the message is transliterated, so the QR code needs no ECI header and every bank app reads it.
 */
final class Spayd
{
    private const int MESSAGE_MAX_LENGTH = 60;

    public static function payment(BankAccount $account, int $amountCzk, int $variableSymbol, ?string $message = null): string
    {
        $fields = [
            'ACC' => $account->iban,
            'AM' => number_format($amountCzk, 2, '.', ''),
            'CC' => 'CZK',
            'X-VS' => (string) $variableSymbol,
        ];

        // „*“ separates the fields and „%“ starts an escape sequence, so neither may appear in a value.
        $message = trim((string) preg_replace('/[\s*%]+/', ' ', u($message ?? '')->ascii()->toString()));
        if ('' !== $message) {
            $fields['MSG'] = mb_substr($message, 0, self::MESSAGE_MAX_LENGTH);
        }

        $payload = 'SPD*1.0';
        foreach ($fields as $key => $value) {
            $payload .= '*'.$key.':'.$value;
        }

        return $payload;
    }
}
