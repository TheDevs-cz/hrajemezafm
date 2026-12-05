<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Event\PlayerPaymentConfirmed;
use App\Repository\PlayerRepository;
use App\Service\Mail\PlayerMailContext;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

#[AsMessageHandler(bus: 'event.bus')]
final readonly class SendPaymentConfirmationEmail
{
    public function __construct(
        private PlayerRepository $players,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(PlayerPaymentConfirmed $event): void
    {
        $player = $this->players->get($event->playerId);
        if (null === $player->email) {
            return;
        }

        $this->mailer->send((new TemplatedEmail())
            ->to(new Address($player->email, $player->displayName()))
            ->subject(sprintf('Startovné máme, tým %s je tvůj', $player->teamName()))
            ->htmlTemplate('emails/payment_confirmation.html.twig')
            ->textTemplate('emails/payment_confirmation.txt.twig')
            ->context(PlayerMailContext::of($player)));
    }
}
