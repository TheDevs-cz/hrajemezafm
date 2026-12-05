<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Event\PaymentInstructionsRequested;
use App\Repository\PlayerRepository;
use App\Service\Mail\PaymentQrCode;
use App\Service\Mail\PlayerMailContext;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

/**
 * Sends the bank account to a player who registered before it was known. Like the payment confirmation, the queued
 * e-mail and paymentInstructionsSentAt are committed together; when queueing fails, the player stays pending.
 */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class SendPaymentInstructionsEmail
{
    public function __construct(
        private PlayerRepository $players,
        private MailerInterface $mailer,
        private ClockInterface $clock,
        private PaymentQrCode $qrCode,
    ) {
    }

    public function __invoke(PaymentInstructionsRequested $event): void
    {
        // The row lock makes two quick clicks in parallel requests send a single e-mail.
        $player = $this->players->getForUpdate($event->playerId);
        if (null === $player->email || !$player->awaitsPaymentInstructions() || null === $player->edition->paymentAccount) {
            return;
        }

        $email = (new TemplatedEmail())
            ->to(new Address($player->email, $player->displayName()))
            ->subject(sprintf('Platební údaje ke startovnému: tým %s', $player->teamName()))
            ->htmlTemplate('emails/payment_instructions.html.twig')
            ->textTemplate('emails/payment_instructions.txt.twig');
        $email->context([...PlayerMailContext::of($player), ...$this->qrCode->embedInto($email, $player)]);
        $this->mailer->send($email);

        $player->markPaymentInstructionsSent(\DateTimeImmutable::createFromInterface($this->clock->now()));
    }
}
