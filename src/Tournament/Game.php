<?php

declare(strict_types=1);

namespace App\Tournament;

enum Game: string
{
    case Fifa = 'fifa';
    case Nhl = 'nhl';

    public function label(): string
    {
        return match ($this) {
            self::Fifa => 'FIFA Cup (FC)',
            self::Nhl => 'NHL Cup',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Fifa => 'FIFA Cup',
            self::Nhl => 'NHL Cup',
        };
    }

    public function matchMinutes(): int
    {
        return match ($this) {
            self::Fifa => 15,
            self::Nhl => 20,
        };
    }

    public function stationLabel(): string
    {
        return match ($this) {
            self::Fifa => 'Stanice FIFA',
            self::Nhl => 'Stanice NHL',
        };
    }
}
