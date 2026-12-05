<?php

declare(strict_types=1);

namespace App\Command\DeletePlayer;

use App\Exception\PlayerAlreadyDrawn;
use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeletePlayerHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(DeletePlayerCommand $command): void
    {
        $edition = $this->editions->lockActiveForWrite();
        $player = $this->players->getInEdition($edition, $command->playerId);

        if ($player->competition->isDrawn()) {
            throw new PlayerAlreadyDrawn();
        }

        $this->audit->record('player.deleted', 'player', $player->id, ['nickname' => $player->nickname, 'game' => $player->competition->game->value]);
        $player->release();
        $this->players->remove($player);
    }
}
