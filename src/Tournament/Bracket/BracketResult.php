<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

use App\Exception\InvalidScore;
use App\Tournament\TieWinner;

/**
 * A stored bracket score. It does not require a tie winner for a draw: the command handlers enforce that,
 * while the resolver keeps the prototype's reading of any stored state.
 */
final readonly class BracketResult
{
    public function __construct(
        public int $home,
        public int $away,
        public ?TieWinner $tieWinner = null,
    ) {
        if ($home < 0 || $away < 0) {
            throw new InvalidScore();
        }
    }

    public function isDraw(): bool
    {
        return $this->home === $this->away;
    }

    /** Prototype rule `h > a || (h == a && w == 'h')`: a draw without a tie winner advances the away side. */
    public function homeWins(): bool
    {
        return $this->home > $this->away || ($this->isDraw() && TieWinner::Home === $this->tieWinner);
    }
}
