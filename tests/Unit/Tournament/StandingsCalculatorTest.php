<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Tournament\Score;
use App\Tournament\StandingRow;
use App\Tournament\StandingsCalculator;
use PHPUnit\Framework\TestCase;

final class StandingsCalculatorTest extends TestCase
{
    private const array POSITIONS = [1 => 'a', 2 => 'b', 3 => 'c', 4 => 'd', 5 => 'e', 6 => 'f'];

    public function testWithoutResultsTheOrderIsThePosition(): void
    {
        $rows = StandingsCalculator::calculate(self::POSITIONS, []);

        self::assertSame([1, 2, 3, 4, 5, 6], array_map(static fn (StandingRow $row): int => $row->rank, $rows));
        self::assertSame(['a', 'b', 'c', 'd', 'e', 'f'], array_map(static fn (StandingRow $row): ?string => $row->playerId, $rows));
    }

    public function testWinDrawAndLossAreCounted(): void
    {
        // Match 1: 1–6, match 2: 2–5, match 3: 3–4.
        $rows = self::byPlayer(StandingsCalculator::calculate(self::POSITIONS, [
            1 => new Score(0, 2),
            2 => new Score(1, 1),
        ]));

        self::assertSame([1, 1, 0, 0, 2, 0, 2, 3], self::stats($rows['f']));
        self::assertSame([1, 0, 0, 1, 0, 2, -2, 0], self::stats($rows['a']));
        self::assertSame([1, 0, 1, 0, 1, 1, 0, 1], self::stats($rows['b']));
        self::assertSame([0, 0, 0, 0, 0, 0, 0, 0], self::stats($rows['c']));
        self::assertSame(1, $rows['f']->rank);
    }

    public function testTiesAreBrokenByGoalDifferenceThenGoalsForThenPosition(): void
    {
        // Match 1: a–f 1:0, match 2: b–e 3:2, match 3: c–d 1:0.
        // b is ahead of a and c on goals for; a is ahead of c on position; e is ahead of d on goals for.
        $rows = StandingsCalculator::calculate(self::POSITIONS, [1 => new Score(1, 0), 2 => new Score(3, 2), 3 => new Score(1, 0)]);

        self::assertSame(['b', 'a', 'c', 'e', 'd', 'f'], array_map(static fn (StandingRow $row): ?string => $row->playerId, $rows));
    }

    public function testEmptySlotsAreKept(): void
    {
        $rows = StandingsCalculator::calculate([1 => 'seed', 2 => null, 3 => null, 4 => null, 5 => null, 6 => null], []);

        self::assertSame('seed', $rows[0]->playerId);
        self::assertNull($rows[5]->playerId);
        self::assertSame(6, $rows[5]->position);
    }

    /**
     * @param list<StandingRow> $rows
     *
     * @return array<string, StandingRow>
     */
    private static function byPlayer(array $rows): array
    {
        $byPlayer = [];
        foreach ($rows as $row) {
            $byPlayer[(string) $row->playerId] = $row;
        }

        return $byPlayer;
    }

    /**
     * @return list<int>
     */
    private static function stats(StandingRow $row): array
    {
        return [$row->played, $row->won, $row->drawn, $row->lost, $row->goalsFor, $row->goalsAgainst, $row->goalDiff, $row->points];
    }
}
