<?php

declare(strict_types=1);

namespace App\Command\AnonymizeEdition;

use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Audit\AuditTrail;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * GDPR: wipes name, e-mail, phone and age of every player of the edition. Nicknames, notes, teams and results stay.
 */
#[AsMessageHandler]
final readonly class AnonymizeEditionHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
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
        foreach ($this->players->listInEdition($edition) as $player) {
            if (null === $player->anonymizedAt) {
                $player->anonymize($now);
                ++$count;
            }
        }

        $this->audit->record('edition.anonymized', 'edition', $edition->id, ['players' => $count]);

        return $count;
    }
}
