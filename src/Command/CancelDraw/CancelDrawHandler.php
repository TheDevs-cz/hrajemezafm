<?php

declare(strict_types=1);

namespace App\Command\CancelDraw;

use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class CancelDrawHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(CancelDrawCommand $command): void
    {
        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);

        $competition->cancelDraw();

        $this->audit->record('competition.draw_cancelled', 'competition', $competition->id, ['game' => $command->game->value]);
    }
}
