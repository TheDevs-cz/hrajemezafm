<?php

declare(strict_types=1);

namespace App\Event;

use Symfony\Component\Uid\Uuid;

/**
 * Recorded the first time a player is marked as paid. Later toggles do not record it again.
 */
final readonly class PlayerPaymentConfirmed
{
    public function __construct(
        public Uuid $playerId,
    ) {
    }
}
