<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Tournament\Bracket\BracketMatchView;
use App\Tournament\Bracket\BracketResolver;
use App\Tournament\Bracket\BracketResult;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Bracket\BracketView;
use App\Tournament\Bracket\Participant;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use App\Tournament\Score;
use App\Tournament\StandingRow;
use App\Tournament\StandingsCalculator;
use App\Tournament\TieWinner;

/**
 * Maps the prototype's fixture shapes (0-based slots, match keys `A0`, bracket `los`) to the domain API and back.
 */
final class GoldenFixtures
{
    public const string DIRECTORY = __DIR__.'/../../Fixtures/golden';

    /**
     * @return array<string, mixed>
     */
    public static function load(string $file): array
    {
        $data = json_decode((string) file_get_contents(self::DIRECTORY.'/'.$file), true, flags: JSON_THROW_ON_ERROR);
        \assert(is_array($data));

        return $data;
    }

    /**
     * @param list<?string> $slots
     *
     * @return array<int, ?string>
     */
    public static function positions(array $slots): array
    {
        $positions = [];
        foreach ($slots as $slot => $playerId) {
            $positions[$slot + 1] = $playerId;
        }

        return $positions;
    }

    /**
     * @param array<string, array{h: int, a: int}> $groupResults
     *
     * @return array<int, Score>
     */
    public static function groupScores(array $groupResults, GroupLetter $group): array
    {
        $scores = [];
        foreach ($groupResults as $key => $result) {
            if (str_starts_with($key, $group->value)) {
                $scores[(int) substr($key, 1) + 1] = new Score($result['h'], $result['a']);
            }
        }

        return $scores;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, list<StandingRow>>
     */
    public static function standings(array $input): array
    {
        /** @var array<string, list<?string>> $groups */
        $groups = $input['groups'];
        /** @var array<string, array{h: int, a: int}> $results */
        $results = $input['groupResults'] ?? [];

        $standings = [];
        foreach (GroupLetter::cases() as $group) {
            $standings[$group->value] = StandingsCalculator::calculate(self::positions($groups[$group->value]), self::groupScores($results, $group));
        }

        return $standings;
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function bracket(array $input, BracketType $type): BracketView
    {
        $rankings = null;
        if (true === $input['groupsClosed']) {
            $rankings = array_map(
                static fn (array $rows): array => array_map(static fn (StandingRow $row): string => (string) $row->playerId, $rows),
                self::standings($input),
            );
        }

        /** @var array<string, array<string, array{h: int, a: int, w: string}>> $bracketResults */
        $bracketResults = $input['bracketResults'] ?? [];
        $results = [];
        foreach ($bracketResults[BracketType::Losers === $type ? 'los' : 'main'] ?? [] as $key => $result) {
            $results[$key] = new BracketResult($result['h'], $result['a'], match ($result['w']) {
                'h' => TieWinner::Home,
                'a' => TieWinner::Away,
                default => null,
            });
        }

        return BracketResolver::resolve($type, $rankings, $results);
    }

    /**
     * @return array<string, mixed>
     */
    public static function standingRowToFixture(StandingRow $row): array
    {
        return [
            'rank' => $row->rank,
            'id' => $row->playerId,
            'slot' => $row->position - 1,
            'played' => $row->played,
            'won' => $row->won,
            'drawn' => $row->drawn,
            'lost' => $row->lost,
            'goalsFor' => $row->goalsFor,
            'goalsAgainst' => $row->goalsAgainst,
            'goalDiff' => $row->goalDiff,
            'points' => $row->points,
        ];
    }

    /**
     * @param array<int, ?string> $positions
     * @param array<int, Score>   $scores
     *
     * @return list<array<string, mixed>>
     */
    public static function matchesToFixture(GroupLetter $group, array $positions, array $scores): array
    {
        $matches = [];
        foreach (GroupSchedule::matches() as $match) {
            $score = $scores[$match->number] ?? null;
            $matches[] = [
                'number' => $match->number,
                'key' => $group->value.($match->number - 1),
                'round' => $match->round,
                'home' => $positions[$match->homePosition],
                'away' => $positions[$match->awayPosition],
                'homeSlot' => $match->homePosition - 1,
                'awaySlot' => $match->awayPosition - 1,
                'result' => null === $score ? null : ['h' => $score->home, 'a' => $score->away],
            ];
        }

        return $matches;
    }

    /**
     * @return array<string, mixed>
     */
    public static function bracketToFixture(BracketView $view): array
    {
        return [
            'matches' => array_map(self::matchToFixture(...), $view->matches),
            'champion' => $view->champion,
            'thirdPlace' => $view->thirdPlace,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function matchToFixture(BracketMatchView $match): array
    {
        $participant = static fn (Participant $side): array => ['id' => $side->playerId, 'label' => $side->label];

        return [
            'name' => $match->name,
            'home' => $participant($match->home),
            'away' => $participant($match->away),
            'ready' => $match->ready,
            'result' => null === $match->result ? null : [
                'h' => $match->result->home,
                'a' => $match->result->away,
                'w' => match ($match->result->tieWinner) {
                    TieWinner::Home => 'h',
                    TieWinner::Away => 'a',
                    null => '',
                },
            ],
            'winner' => $match->winnerId,
            'loser' => $match->loserId,
        ];
    }
}
