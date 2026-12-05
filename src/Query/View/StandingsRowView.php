<?php

declare(strict_types=1);

namespace App\Query\View;

final readonly class StandingsRowView
{
    public function __construct(
        public int $rank,
        /** Position 1–6 from the draw. */
        public int $position,
        /** Null = empty slot, render „Volné místo“. */
        public ?PlayerLabel $player,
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
