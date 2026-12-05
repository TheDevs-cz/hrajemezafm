<?php

declare(strict_types=1);

namespace App\Command\CancelPlayerPayment;

use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class CancelPlayerPaymentHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(CancelPlayerPaymentCommand $command): void
    {
        $edition = $this->editions->lockActiveForWrite();
        $player = $this->players->getInEdition($edition, $command->playerId);

        $player->cancelPayment();

        $this->audit->record('player.payment_cancelled', 'player', $player->id, ['nickname' => $player->nickname]);
    }
}
