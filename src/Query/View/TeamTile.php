<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * A catalog team in the public club list, with its availability.
 */
final readonly class TeamTile
{
    public function __construct(
        public string $code,
        public TeamEmblem $emblem,
        public TeamState $state,
    ) {
    }
}
