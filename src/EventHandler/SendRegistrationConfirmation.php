<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Event\PlayerRegistered;
use App\Repository\PlayerRepository;
use App\Service\Mail\PaymentQrCode;
use App\Service\Mail\PlayerMailContext;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

/**
 * Confirms the reservation to the player, with the payment instructions. When the edition already has a bank
 * account, the e-mail carries it and the player is marked, so the follow-up payment e-mail skips them.
 */
#[AsMessageHandler(bus: 'event.bus')]
final readonly class SendRegistrationConfirmation
{
    public function __construct(
        private PlayerRepository $players,
        private MailerInterface $mailer,
        private ClockInterface $clock,
        private PaymentQrCode $qrCode,
    ) {
    }

    public function __invoke(PlayerRegistered $event): void
    {
        // The row lock serialises this with a follow-up payment e-mail sent at the same moment.
        $player = $this->players->getForUpdate($event->playerId);
        if (null === $player->email) {
            return;
        }

        $email = (new TemplatedEmail())
            ->to(new Address($player->email, $player->displayName()))
            ->subject(sprintf('Přihláška do eCupu: tým %s máš v rezervaci', $player->teamName()))
            ->htmlTemplate('emails/registration_confirmation.html.twig')
            ->textTemplate('emails/registration_confirmation.txt.twig');
        $email->context([...PlayerMailContext::of($player), ...$this->qrCode->embedInto($email, $player)]);
        $this->mailer->send($email);

        if (null !== $player->edition->paymentAccount) {
            $player->markPaymentInstructionsSent(\DateTimeImmutable::createFromInterface($this->clock->now()));
        }
    }
}
