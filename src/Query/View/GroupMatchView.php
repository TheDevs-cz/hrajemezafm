<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\Score;

final readonly class GroupMatchView
{
    public function __construct(
        /** 1–15, „Zápas {n}“. */
        public int $number,
        public int $round,
        public MatchSide $home,
        public MatchSide $away,
        /** Null = not played yet, render „– : –“ (admin „nezapsáno“). */
        public ?Score $score,
    ) {
    }
}
