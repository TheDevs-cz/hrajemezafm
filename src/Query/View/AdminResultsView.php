<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * Tab „Výsledky“ (group results wizard).
 */
final readonly class AdminResultsView
{
    /**
     * @param list<AdminGroupResults> $groups A–D, empty before the draw
     */
    public function __construct(
        public bool $drawn,
        public bool $groupsClosed,
        public int $played,
        public int $totalMatches,
        public array $groups,
        /** All results entered and groups still open. */
        public bool $canClose,
        /** „Všechny zápasy jsou zapsané.“ / „Zbývá zapsat 5 zápasů.“ */
        public string $closeNote,
    ) {
    }
}
