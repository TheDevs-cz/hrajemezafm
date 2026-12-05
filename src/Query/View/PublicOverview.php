<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\Game;

/**
 * Everything the landing page shows for one game.
 */
final readonly class PublicOverview
{
    /**
     * @param list<TeamSection> $teamSections FIFA tiers or NHL divisions
     * @param list<TeamOption>  $freeTeams    for the registration select, in catalog order
     * @param list<GroupTable>  $groups       A, B, C, D
     */
    public function __construct(
        public Game $game,
        public EditionInfo $edition,
        public array $teamSections,
        public int $freeTeamCount,
        /** „Zbývá 1 klub“, „Zbývají 3 kluby“, „Zbývá 12 klubů“ (NHL: tým/týmy/týmů). */
        public string $freeTeamsLabel,
        public array $freeTeams,
        public int $playerCount,
        public bool $full,
        public array $groups,
        public BracketBoard $mainBracket,
        public BracketBoard $losersBracket,
    ) {
    }
}
