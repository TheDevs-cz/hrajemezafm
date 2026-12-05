<?php

declare(strict_types=1);

namespace App\Command\CancelDraw;

use App\Tournament\Game;

final readonly class CancelDrawCommand
{
    public function __construct(
        public Game $game,
    ) {
    }
}
