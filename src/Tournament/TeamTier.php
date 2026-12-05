<?php

declare(strict_types=1);

namespace App\Tournament;

/**
 * Star rating of a FIFA club in the catalog (brief §2.4).
 */
enum TeamTier: string
{
    case FiveStars = '5';
    case FourAndHalfStars = '4.5';

    public function label(): string
    {
        return match ($this) {
            self::FiveStars => '★★★★★  5 hvězdiček',
            self::FourAndHalfStars => '★★★★½  4,5 hvězdičky',
        };
    }
}
