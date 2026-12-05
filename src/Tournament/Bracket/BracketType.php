<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

enum BracketType: string
{
    case Main = 'main';
    case Losers = 'losers';

    public function label(): string
    {
        return match ($this) {
            self::Main => 'Hlavní pavouk',
            self::Losers => 'Pavouk poražených',
        };
    }

    /** Group rank that seeds the bracket: 1st+2nd for the main bracket, 3rd+4th for the losers bracket. */
    public function firstRank(): int
    {
        return match ($this) {
            self::Main => 1,
            self::Losers => 3,
        };
    }
}
