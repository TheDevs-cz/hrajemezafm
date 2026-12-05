<?php

declare(strict_types=1);

namespace App\Tournament;

final readonly class StandingsCalculator
{
    public const int POINTS_FOR_WIN = 3;
    public const int POINTS_FOR_DRAW = 1;

    /**
     * @param array<int, ?string> $positions player id by position 1..6 (null = empty slot)
     * @param array<int, Score>   $results   entered results by match number 1..15
     *
     * @return list<StandingRow>
     */
    public static function calculate(array $positions, array $results): array
    {
        $stats = [];
        foreach ($positions as $position => $playerId) {
            $stats[$position] = ['playerId' => $playerId, 'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'for' => 0, 'against' => 0, 'points' => 0];
        }

        foreach (GroupSchedule::matches() as $match) {
            $score = $results[$match->number] ?? null;
            if (null === $score) {
                continue;
            }

            $home = &$stats[$match->homePosition];
            $away = &$stats[$match->awayPosition];
            ++$home['played'];
            ++$away['played'];
            $home['for'] += $score->home;
            $home['against'] += $score->away;
            $away['for'] += $score->away;
            $away['against'] += $score->home;

            if ($score->home > $score->away) {
                ++$home['won'];
                ++$away['lost'];
                $home['points'] += self::POINTS_FOR_WIN;
            } elseif ($score->home < $score->away) {
                ++$away['won'];
                ++$home['lost'];
                $away['points'] += self::POINTS_FOR_WIN;
            } else {
                ++$home['drawn'];
                ++$away['drawn'];
                $home['points'] += self::POINTS_FOR_DRAW;
                $away['points'] += self::POINTS_FOR_DRAW;
            }
            unset($home, $away);
        }

        $rows = [];
        foreach ($stats as $position => $row) {
            $rows[] = new StandingRow(0, $position, $row['playerId'], $row['played'], $row['won'], $row['drawn'], $row['lost'], $row['for'], $row['against'], $row['for'] - $row['against'], $row['points']);
        }
        usort($rows, StandingsOrder::compare(...));

        $ranked = [];
        foreach ($rows as $index => $row) {
            $ranked[] = new StandingRow($index + 1, $row->position, $row->playerId, $row->played, $row->won, $row->drawn, $row->lost, $row->goalsFor, $row->goalsAgainst, $row->goalDiff, $row->points);
        }

        return $ranked;
    }
}
