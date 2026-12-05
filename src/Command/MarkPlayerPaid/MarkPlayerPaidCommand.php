<?php

declare(strict_types=1);

namespace App\Command\MarkPlayerPaid;

use Symfony\Component\Uid\Uuid;

final readonly class MarkPlayerPaidCommand
{
    public function __construct(
        public Uuid $playerId,
    ) {
    }
}
