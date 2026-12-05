<?php

declare(strict_types=1);

namespace App\Tournament;

/**
 * NHL division of a team in the catalog (brief §2.4), in display order.
 */
enum NhlDivision: string
{
    case Atlantic = 'atlantic';
    case Metropolitan = 'metropolitan';
    case Central = 'central';
    case Pacific = 'pacific';

    public function label(): string
    {
        return strtoupper($this->value);
    }
}
