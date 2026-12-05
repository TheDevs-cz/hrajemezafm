<?php

declare(strict_types=1);

namespace App\Tournament;

/**
 * Prototype order: points, goal difference, goals for, then draw position.
 * The rules page also mentions head-to-head; that is an open question for the club,
 * so the comparator is isolated here to change it in one place.
 */
final readonly class StandingsOrder
{
    public static function compare(StandingRow $a, StandingRow $b): int
    {
        return $b->points <=> $a->points
            ?: $b->goalDiff <=> $a->goalDiff
            ?: $b->goalsFor <=> $a->goalsFor
            ?: $a->position <=> $b->position;
    }
}
