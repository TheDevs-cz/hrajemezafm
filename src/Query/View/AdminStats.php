<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * The four summary tiles of one competition.
 */
final readonly class AdminStats
{
    public function __construct(
        /** „{registered}/{capacity}“ Přihlášeno. */
        public int $registered,
        public int $capacity,
        public int $paid,
        public int $reserved,
        /** „{played}/{totalMatches}“ Odehráno ve skupinách; null before the draw („—“). */
        public ?int $played,
        public int $totalMatches,
    ) {
    }
}
