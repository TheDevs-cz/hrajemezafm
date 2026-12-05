<?php

declare(strict_types=1);

namespace App\Command\ReopenGroups;

use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class ReopenGroupsHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(ReopenGroupsCommand $command): void
    {
        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);

        $competition->reopenGroups();

        $this->audit->record('competition.groups_reopened', 'competition', $competition->id, ['game' => $command->game->value]);
    }
}
