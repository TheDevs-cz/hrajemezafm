<?php

declare(strict_types=1);

namespace App\Command\DeleteBracketResult;

use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;

final readonly class DeleteBracketResultCommand
{
    public function __construct(
        public Game $game,
        public BracketType $bracket,
        public BracketKey $key,
    ) {
    }
}
