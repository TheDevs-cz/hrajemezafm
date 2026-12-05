<?php

declare(strict_types=1);

namespace App\Command\MarkPlayerPaid;

use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Audit\AuditTrail;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class MarkPlayerPaidHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
        private AuditTrail $audit,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(MarkPlayerPaidCommand $command): void
    {
        $edition = $this->editions->lockActiveForWrite();
        $player = $this->players->getInEdition($edition, $command->playerId);

        $player->markPaid(\DateTimeImmutable::createFromInterface($this->clock->now()), notifyPlayer: true);

        $this->audit->record('player.marked_paid', 'player', $player->id, ['nickname' => $player->nickname]);
    }
}
