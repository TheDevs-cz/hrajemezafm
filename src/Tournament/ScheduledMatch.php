<?php

declare(strict_types=1);

namespace App\Tournament;

final readonly class ScheduledMatch
{
    public function __construct(
        public int $number,
        public int $round,
        public int $homePosition,
        public int $awayPosition,
    ) {
    }
}
