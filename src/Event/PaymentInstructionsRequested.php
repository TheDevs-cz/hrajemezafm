<?php

declare(strict_types=1);

namespace App\Event;

use Symfony\Component\Uid\Uuid;

/**
 * The organiser sent the bank account to the players who registered before it was known.
 */
final readonly class PaymentInstructionsRequested
{
    public function __construct(
        public Uuid $playerId,
    ) {
    }
}
