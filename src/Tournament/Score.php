<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Exception\InvalidScore;

final readonly class Score
{
    public function __construct(
        public int $home,
        public int $away,
    ) {
        if ($home < 0 || $away < 0) {
            throw new InvalidScore();
        }
    }
}
