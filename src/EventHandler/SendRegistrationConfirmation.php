<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Event\PlayerRegistered;
use App\Repository\PlayerRepository;
use App\Service\Mail\PlayerMailContext;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

/**
 * Confirms the reservation to the player, with the payment instructions.
 */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class SendRegistrationConfirmation
{
    public function __construct(
        private PlayerRepository $players,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(PlayerRegistered $event): void
    {
        $player = $this->players->get($event->playerId);
        if (null === $player->email) {
            return;
        }

        $this->mailer->send((new TemplatedEmail())
            ->to(new Address($player->email, $player->displayName()))
            ->subject(sprintf('Přihláška do eCupu: tým %s máš v rezervaci', $player->teamName()))
            ->htmlTemplate('emails/registration_confirmation.html.twig')
            ->textTemplate('emails/registration_confirmation.txt.twig')
            ->context(PlayerMailContext::of($player)));
    }
}
