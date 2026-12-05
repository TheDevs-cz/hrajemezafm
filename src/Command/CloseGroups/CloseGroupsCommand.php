<?php

declare(strict_types=1);

namespace App\Command\CloseGroups;

use App\Tournament\Game;

final readonly class CloseGroupsCommand
{
    public function __construct(
        public Game $game,
    ) {
    }
}
