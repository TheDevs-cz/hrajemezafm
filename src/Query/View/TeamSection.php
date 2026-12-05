<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * A FIFA tier („★★★★★  5 hvězdiček“) or an NHL division („ATLANTIC“) of the club list.
 */
final readonly class TeamSection
{
    /**
     * @param list<TeamTile> $teams
     */
    public function __construct(
        public string $heading,
        public array $teams,
    ) {
    }
}
