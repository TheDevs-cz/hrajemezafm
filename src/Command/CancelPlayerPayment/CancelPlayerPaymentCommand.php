<?php

declare(strict_types=1);

namespace App\Command\CancelPlayerPayment;

use Symfony\Component\Uid\Uuid;

final readonly class CancelPlayerPaymentCommand
{
    public function __construct(
        public Uuid $playerId,
    ) {
    }
}
