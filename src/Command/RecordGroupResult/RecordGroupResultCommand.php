<?php

declare(strict_types=1);

namespace App\Command\RecordGroupResult;

use App\Tournament\Game;
use App\Tournament\GroupLetter;

final readonly class RecordGroupResultCommand
{
    public function __construct(
        public Game $game,
        public GroupLetter $group,
        /** 1–15. */
        public int $matchNumber,
        /** Null when the field was left empty („Zadej skóre obou hráčů.“). */
        public ?int $homeScore,
        public ?int $awayScore,
    ) {
    }
}
