<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

enum BracketKey: string
{
    case Q1 = 'q1';
    case Q2 = 'q2';
    case Q3 = 'q3';
    case Q4 = 'q4';
    case S1 = 's1';
    case S2 = 's2';
    case F = 'f';
    case T = 't';

    public function name(BracketType $type): string
    {
        return match ($this) {
            self::Q1 => 'Čtvrtfinále 1',
            self::Q2 => 'Čtvrtfinále 2',
            self::Q3 => 'Čtvrtfinále 3',
            self::Q4 => 'Čtvrtfinále 4',
            self::S1 => 'Semifinále 1',
            self::S2 => 'Semifinále 2',
            self::F => BracketType::Losers === $type ? 'Finále poražených' : 'Finále',
            self::T => 'O 3. místo',
        };
    }

    /** 1 = quarter-finals, 2 = semi-finals, 3 = final and 3rd place match. */
    public function round(): int
    {
        return match ($this) {
            self::Q1, self::Q2, self::Q3, self::Q4 => 1,
            self::S1, self::S2 => 2,
            self::F, self::T => 3,
        };
    }

    public function roundLabel(): string
    {
        return match ($this->round()) {
            1 => 'Čtvrtfinále',
            2 => 'Semifinále',
            default => 'Finále',
        };
    }
}
