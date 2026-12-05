<?php

declare(strict_types=1);

namespace App\Command\RecordBracketResult;

use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\TieWinner;

final readonly class RecordBracketResultCommand
{
    public function __construct(
        public Game $game,
        public BracketType $bracket,
        public BracketKey $key,
        public ?int $homeScore,
        public ?int $awayScore,
        /** Who won overtime / penalties; required for a draw, ignored otherwise. */
        public ?TieWinner $tieWinner,
    ) {
    }
}
