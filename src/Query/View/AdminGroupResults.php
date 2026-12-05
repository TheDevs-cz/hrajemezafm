<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\GroupLetter;

final readonly class AdminGroupResults
{
    /**
     * @param list<GroupMatchView> $matches the 15 matches in number order
     */
    public function __construct(
        public GroupLetter $letter,
        public array $matches,
    ) {
    }

    /**
     * The next unplayed match after the given one in this group (the wizard jumps there after saving).
     */
    public function nextUnplayedAfter(int $matchNumber): ?GroupMatchView
    {
        foreach ($this->matches as $match) {
            if ($match->number > $matchNumber && null === $match->score) {
                return $match;
            }
        }

        return null;
    }
}
