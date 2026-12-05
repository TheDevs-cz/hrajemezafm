<?php

declare(strict_types=1);

namespace App\Tournament;

/** Who won a drawn bracket game in overtime, penalties or shootout. */
enum TieWinner: string
{
    case Home = 'home';
    case Away = 'away';
}
