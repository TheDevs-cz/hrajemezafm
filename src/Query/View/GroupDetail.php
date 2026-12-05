<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\Game;
use App\Tournament\GroupLetter;

/**
 * The group page: table and the 15-match schedule in 5 rounds.
 */
final readonly class GroupDetail
{
    /**
     * @param list<GroupRound> $rounds
     */
    public function __construct(
        public Game $game,
        public GroupLetter $letter,
        public bool $drawn,
        public GroupTable $table,
        public array $rounds,
        /** „Stanice FIFA 1“ … „Stanice NHL 4“. */
        public string $station,
        public int $matchMinutes,
    ) {
    }
}
