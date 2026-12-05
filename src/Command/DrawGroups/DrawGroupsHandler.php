<?php

declare(strict_types=1);

namespace App\Command\DrawGroups;

use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use App\Repository\PlayerRepository;
use App\Service\Identity\ProvideIdentity;
use Psr\Clock\ClockInterface;
use Random\Randomizer;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DrawGroupsHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
        private PlayerRepository $players,
        private Randomizer $randomizer,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(DrawGroupsCommand $command): void
    {
        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);

        $competition->draw(
            $this->players->listInCompetition($competition),
            $this->randomizer,
            $this->identity,
            \DateTimeImmutable::createFromInterface($this->clock->now()),
        );

        $this->audit->record('competition.drawn', 'competition', $competition->id, ['game' => $command->game->value]);
    }
}
