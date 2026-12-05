<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Event\PlayerPaymentConfirmed;
use App\Repository\PlayerRepository;
use App\Service\Mail\PlayerMailContext;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

/**
 * Sends the payment confirmation once per player. The event bus wraps this handler in a transaction, and the mail
 * queue is a table of the same database, so the queued e-mail and paymentConfirmationSentAt are committed together.
 * When queueing fails, both are rolled back and the next „Zaplaceno“ tries again.
 */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class SendPaymentConfirmationEmail
{
    public function __construct(
        private PlayerRepository $players,
        private MailerInterface $mailer,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(PlayerPaymentConfirmed $event): void
    {
        // The row lock makes two quick „Zaplaceno“ clicks in parallel requests send a single e-mail.
        $player = $this->players->getForUpdate($event->playerId);
        if (null === $player->email || null !== $player->paymentConfirmationSentAt) {
            return;
        }

        $this->mailer->send((new TemplatedEmail())
            ->to(new Address($player->email, $player->displayName()))
            ->subject(sprintf('Startovné máme, tým %s je tvůj', $player->teamName()))
            ->htmlTemplate('emails/payment_confirmation.html.twig')
            ->textTemplate('emails/payment_confirmation.txt.twig')
            ->context(PlayerMailContext::of($player)));

        $player->markPaymentConfirmationSent(\DateTimeImmutable::createFromInterface($this->clock->now()));
    }
}
