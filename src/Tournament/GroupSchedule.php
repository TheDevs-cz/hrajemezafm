<?php

declare(strict_types=1);

namespace App\Tournament;

/**
 * Fixed round-robin schedule of a group of six (prototype `ES.pairs`), three matches per round.
 */
final readonly class GroupSchedule
{
    public const int MATCH_COUNT = 15;
    public const int MATCHES_PER_ROUND = 3;

    /** Pairs of positions [home, away] in match order 1..15. */
    private const array PAIRS = [
        [1, 6], [2, 5], [3, 4],
        [1, 5], [6, 4], [2, 3],
        [1, 4], [5, 3], [6, 2],
        [1, 3], [4, 2], [5, 6],
        [1, 2], [3, 6], [4, 5],
    ];

    /**
     * @return list<ScheduledMatch>
     */
    public static function matches(): array
    {
        $matches = [];
        foreach (self::PAIRS as $index => [$home, $away]) {
            $matches[] = new ScheduledMatch(
                number: $index + 1,
                round: intdiv($index, self::MATCHES_PER_ROUND) + 1,
                homePosition: $home,
                awayPosition: $away,
            );
        }

        return $matches;
    }

    public static function match(int $number): ScheduledMatch
    {
        if ($number < 1 || $number > self::MATCH_COUNT) {
            throw new \InvalidArgumentException(sprintf('Match number %d is out of range 1..%d.', $number, self::MATCH_COUNT));
        }

        return self::matches()[$number - 1];
    }
}
