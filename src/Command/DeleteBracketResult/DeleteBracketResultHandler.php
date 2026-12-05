<?php

declare(strict_types=1);

namespace App\Command\DeleteBracketResult;

use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeleteBracketResultHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(DeleteBracketResultCommand $command): void
    {
        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);
        $competition->deleteBracketResult($command->bracket, $command->key);

        $this->audit->record('bracket_result.deleted', 'competition', $competition->id, [
            'game' => $command->game->value,
            'bracket' => $command->bracket->value,
            'match' => $command->key->value,
        ]);
    }
}
