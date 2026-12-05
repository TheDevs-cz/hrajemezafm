<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

/**
 * One side of a bracket match. The label names the source („1. místo (A)“, „Vítěz ČF 1“);
 * it stays with the player while they advance.
 */
final readonly class Participant
{
    public function __construct(
        public ?string $playerId,
        public string $label,
    ) {
    }

    public function isKnown(): bool
    {
        return null !== $this->playerId;
    }
}
