<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * A side of a group match: the player, or the placeholder „Hráč A3“ before the draw.
 */
final readonly class MatchSide
{
    public function __construct(
        public ?PlayerLabel $player,
        /** Nickname when the player is known, otherwise „Hráč {group}{position}“. */
        public string $label,
        public int $position,
    ) {
    }
}
