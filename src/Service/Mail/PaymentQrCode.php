<?php

declare(strict_types=1);

namespace App\Service\Mail;

use App\Entity\Player;
use App\Service\Payment\BankAccount;
use App\Service\Payment\Spayd;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Embeds the „QR Platba“ image of a player's entry fee into a payment e-mail. The image is an inline attachment
 * (cid:), because many mail clients block data: URIs. A missing account or a failing generator only drops the image.
 */
final readonly class PaymentQrCode
{
    public const string FILE_NAME = 'qr-platba.png';

    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{paymentQrCid?: string} template variables for emails/_payment_details.html.twig
     */
    public function embedInto(Email $email, Player $player): array
    {
        $account = BankAccount::tryParse($player->edition->paymentAccount);
        if (null === $account) {
            return [];
        }

        try {
            $payload = Spayd::payment($account, $player->edition->entryFeeCzk, $player->registrationNumber, $player->displayName());
            // The payload is ASCII, so ISO-8859-1 keeps the QR code free of an ECI header that old readers trip over.
            $png = new PngWriter()->write(new QrCode($payload, new Encoding('ISO-8859-1'), ErrorCorrectionLevel::Medium, 360, 16))->getString();
        } catch (\Throwable $exception) {
            $this->logger->warning('QR payment code could not be generated.', ['exception' => $exception]);

            return [];
        }

        $email->addPart(new DataPart($png, self::FILE_NAME, 'image/png')->asInline());

        return ['paymentQrCid' => self::FILE_NAME];
    }
}
