<?php

declare(strict_types=1);

namespace App\Command\ReopenGroups;

use App\Tournament\Game;

final readonly class ReopenGroupsCommand
{
    public function __construct(
        public Game $game,
    ) {
    }
}
