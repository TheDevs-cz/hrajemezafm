<?php

declare(strict_types=1);

namespace App\Command\CloseGroups;

use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class CloseGroupsHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(CloseGroupsCommand $command): void
    {
        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);

        $competition->closeGroups(\DateTimeImmutable::createFromInterface($this->clock->now()));

        $this->audit->record('competition.groups_closed', 'competition', $competition->id, ['game' => $command->game->value]);
    }
}
