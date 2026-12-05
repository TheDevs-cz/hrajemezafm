<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * One line of a bracket match. Show the player's nickname when known, otherwise the label.
 */
final readonly class BracketSide
{
    public function __construct(
        public ?PlayerLabel $player,
        /** Source place („1. místo (A)“) or placeholder („Vítěz ČF 1“, „Poražený SF 2“). */
        public string $label,
        /** Null = no result yet, render „–“. */
        public ?int $score,
        /** Won a drawn game in overtime or on penalties: append „ P“ (web) or „ (P)“ (admin) to the score. */
        public bool $wonOnTieBreak,
        public bool $winner,
    ) {
    }
}
