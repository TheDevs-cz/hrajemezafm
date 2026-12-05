<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Exception\InvalidPaymentAccount;
use App\Exception\PaymentAccountRequired;

/**
 * A Czech bank account: the domestic format „[prefix-]number/bank code“ or a CZ IBAN.
 * The domestic format is checked loosely (digit counts only, no weighted checksum); an IBAN must pass the mod-97 check.
 */
final readonly class BankAccount
{
    private function __construct(
        /** Normalised form for people: „19-123456789/0800“ or „CZ65 0800 0000 1920 0014 5399“. */
        public string $display,
        /** Compact IBAN for machines (QR payment). */
        public string $iban,
    ) {
    }

    public static function parse(string $input): self
    {
        $compact = (string) preg_replace('/\s+/u', '', $input);
        if ('' === $compact) {
            throw new PaymentAccountRequired();
        }

        if (1 === preg_match('/^cz\d{22}$/i', $compact)) {
            $iban = strtoupper($compact);
            if (1 !== self::mod97(substr($iban, 4).self::countryDigits().substr($iban, 2, 2))) {
                throw new InvalidPaymentAccount();
            }

            return new self(implode(' ', str_split($iban, 4)), $iban);
        }

        if (1 === preg_match('~^(?:(\d{1,6})-)?(\d{2,10})/(\d{4})$~', $compact, $parts)) {
            [, $prefix, $number, $bankCode] = $parts;
            if ('' !== $prefix && 0 === (int) $prefix) {
                $prefix = '';
            }
            if (0 === (int) $number) {
                throw new InvalidPaymentAccount();
            }

            $bban = $bankCode.str_pad($prefix, 6, '0', \STR_PAD_LEFT).str_pad($number, 10, '0', \STR_PAD_LEFT);
            $checkDigits = str_pad((string) (98 - self::mod97($bban.self::countryDigits().'00')), 2, '0', \STR_PAD_LEFT);

            return new self(('' !== $prefix ? $prefix.'-' : '').$number.'/'.$bankCode, 'CZ'.$checkDigits.$bban);
        }

        throw new InvalidPaymentAccount();
    }

    /**
     * The stored account, or null when it is missing or not parseable (then no QR code is generated).
     */
    public static function tryParse(?string $stored): ?self
    {
        if (null === $stored) {
            return null;
        }

        try {
            return self::parse($stored);
        } catch (InvalidPaymentAccount|PaymentAccountRequired) {
            return null;
        }
    }

    /**
     * „CZ“ as digits for the IBAN check (C = 12, Z = 35).
     */
    private static function countryDigits(): string
    {
        return '1235';
    }

    /**
     * Remainder of a long digit string divided by 97, computed in chunks because the number does not fit an int.
     */
    private static function mod97(string $digits): int
    {
        $remainder = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder;
    }
}
