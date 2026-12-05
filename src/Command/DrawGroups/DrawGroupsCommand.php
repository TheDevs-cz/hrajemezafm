<?php

declare(strict_types=1);

namespace App\Command\DrawGroups;

use App\Tournament\Game;

final readonly class DrawGroupsCommand
{
    public function __construct(
        public Game $game,
    ) {
    }
}
