<?php

declare(strict_types=1);

namespace App\Command\AnonymizeEdition;

use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Repository\QueuedMessageRepository;
use App\Service\Audit\AuditTrail;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * GDPR: wipes name, e-mail, phone, age, note and custom team of every player of the edition, and deletes the queued
 * and failed e-mails that contain their addresses. Nicknames, catalog teams and results stay.
 */
#[AsMessageHandler]
final readonly class AnonymizeEditionHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
        private QueuedMessageRepository $queuedMessages,
        private AuditTrail $audit,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return int number of players anonymised by this run
     */
    public function __invoke(AnonymizeEditionCommand $command): int
    {
        $edition = $this->editions->lockForWrite($command->editionSlug);
        $now = \DateTimeImmutable::createFromInterface($this->clock->now());

        $count = 0;
        $emails = [];
        foreach ($this->players->listInEdition($edition) as $player) {
            if (null === $player->anonymizedAt) {
                if (null !== $player->email) {
                    $emails[] = $player->email;
                }
                $player->anonymize($now);
                ++$count;
            }
        }

        $deletedMessages = $this->queuedMessages->deleteMentioning($emails);

        $this->audit->record('edition.anonymized', 'edition', $edition->id, ['players' => $count, 'messages' => $deletedMessages]);

        return $count;
    }
}
