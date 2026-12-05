<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * Tab „Pavouk“: both brackets of the competition.
 */
final readonly class AdminBracketView
{
    public function __construct(
        public bool $groupsClosed,
        public BracketBoard $main,
        public BracketBoard $losers,
    ) {
    }
}
