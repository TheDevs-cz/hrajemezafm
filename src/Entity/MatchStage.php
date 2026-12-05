<?php

declare(strict_types=1);

namespace App\Entity;

use App\Tournament\Bracket\BracketType;

enum MatchStage: string
{
    case Group = 'group';
    case Main = 'main';
    case Losers = 'losers';

    public static function ofBracket(BracketType $type): self
    {
        return match ($type) {
            BracketType::Main => self::Main,
            BracketType::Losers => self::Losers,
        };
    }
}
