<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Entity\Competition;
use App\Event\PlayerRegistered;
use App\Repository\PlayerRepository;
use App\Service\Mail\PlayerMailContext;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

/**
 * Tells the organisers about a new registration. Replying goes straight to the player.
 */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class NotifyAdminOfRegistration
{
    public function __construct(
        private PlayerRepository $players,
        private MailerInterface $mailer,
        #[Autowire(env: 'ADMIN_NOTIFICATION_EMAIL')]
        private string $adminEmail,
    ) {
    }

    public function __invoke(PlayerRegistered $event): void
    {
        $player = $this->players->get($event->playerId);
        if (null === $player->email) {
            return;
        }

        $this->mailer->send((new TemplatedEmail())
            ->to($this->adminEmail)
            ->replyTo(new Address($player->email, trim($player->firstName.' '.$player->lastName)))
            ->subject(sprintf('Nová přihláška: %s (%s)', $player->displayName(), $player->competition->game->shortLabel()))
            ->htmlTemplate('emails/admin_new_registration.html.twig')
            ->textTemplate('emails/admin_new_registration.txt.twig')
            ->context([
                ...PlayerMailContext::of($player),
                'firstName' => $player->firstName,
                'lastName' => $player->lastName,
                'playerEmail' => $player->email,
                'phone' => $player->phone,
                'age' => $player->age,
                'parentalConsent' => $player->parentalConsent,
                'registeredCount' => $this->players->countInCompetition($player->competition),
                'capacity' => Competition::MAX_PLAYERS,
            ]));
    }
}
