<?php

declare(strict_types=1);

namespace App\Tournament;

final readonly class StandingRow
{
    public function __construct(
        public int $rank,
        public int $position,
        public ?string $playerId,
        public int $played,
        public int $won,
        public int $drawn,
        public int $lost,
        public int $goalsFor,
        public int $goalsAgainst,
        public int $goalDiff,
        public int $points,
    ) {
    }
}
