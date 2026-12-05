<?php

declare(strict_types=1);

namespace App\Command\DeleteGroupResult;

use App\Tournament\Game;
use App\Tournament\GroupLetter;

final readonly class DeleteGroupResultCommand
{
    public function __construct(
        public Game $game,
        public GroupLetter $group,
        public int $matchNumber,
    ) {
    }
}
