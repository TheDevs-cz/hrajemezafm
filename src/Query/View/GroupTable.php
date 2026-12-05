<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\GroupLetter;

/**
 * Before the draw a group shows its seed at position 1 and five empty slots.
 */
final readonly class GroupTable
{
    /**
     * @param list<StandingsRowView> $rows in standings order
     */
    public function __construct(
        public GroupLetter $letter,
        public bool $drawn,
        public array $rows,
    ) {
    }
}
