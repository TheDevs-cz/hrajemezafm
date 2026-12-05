<?php

declare(strict_types=1);

namespace App\Command\DeleteGroupResult;

use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeleteGroupResultHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(DeleteGroupResultCommand $command): void
    {
        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);
        $competition->deleteGroupResult($command->group, $command->matchNumber);

        $this->audit->record('group_result.deleted', 'competition', $competition->id, [
            'game' => $command->game->value,
            'match' => $command->group->value.$command->matchNumber,
        ]);
    }
}
