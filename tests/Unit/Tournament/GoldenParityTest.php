<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Tournament\Bracket\BracketClearing;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\DrawEntrant;
use App\Tournament\GroupDraw;
use App\Tournament\GroupLetter;
use App\Tournament\StandingsCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Replays the prototype output in tests/Fixtures/golden (generated from the original JS `ES` object).
 */
final class GoldenParityTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function scenarios(): iterable
    {
        /** @var array{scenarios: list<array{file: string, id: string}>} $index */
        $index = GoldenFixtures::load('index.json');
        foreach ($index['scenarios'] as $scenario) {
            yield $scenario['id'] => [GoldenFixtures::load($scenario['file'])];
        }
    }

    /**
     * @param array<string, mixed> $scenario
     */
    #[DataProvider('scenarios')]
    public function testScenarioMatchesPrototype(array $scenario): void
    {
        /** @var array<string, mixed> $input */
        $input = $scenario['input'];
        /** @var array{played: int, groups: array<string, array{standings: list<mixed>, matches: list<mixed>}>, brackets: array{main: mixed, los: mixed}} $expected */
        $expected = $scenario['expected'];
        /** @var array<string, list<?string>> $groups */
        $groups = $input['groups'];
        /** @var array<string, array{h: int, a: int}> $groupResults */
        $groupResults = $input['groupResults'];

        $played = 0;
        foreach (GroupLetter::cases() as $group) {
            $positions = GoldenFixtures::positions($groups[$group->value]);
            $scores = GoldenFixtures::groupScores($groupResults, $group);
            $standings = StandingsCalculator::calculate($positions, $scores);

            self::assertSame($expected['groups'][$group->value]['standings'], array_map(GoldenFixtures::standingRowToFixture(...), $standings), 'Standings of group '.$group->value);
            self::assertSame($expected['groups'][$group->value]['matches'], GoldenFixtures::matchesToFixture($group, $positions, $scores), 'Matches of group '.$group->value);
            $played += count($scores);
        }

        self::assertSame($expected['played'], $played);
        self::assertSame($expected['brackets']['main'], GoldenFixtures::bracketToFixture(GoldenFixtures::bracket($input, BracketType::Main)));
        self::assertSame($expected['brackets']['los'], GoldenFixtures::bracketToFixture(GoldenFixtures::bracket($input, BracketType::Losers)));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function placeholderStates(): iterable
    {
        /** @var array{states: array<string, array<string, mixed>>} $fixture */
        $fixture = GoldenFixtures::load('bracket-placeholders.json');
        foreach ($fixture['states'] as $name => $state) {
            yield $name => [$state];
        }
    }

    /**
     * @param array<string, mixed> $state
     */
    #[DataProvider('placeholderStates')]
    public function testBracketPlaceholders(array $state): void
    {
        /** @var array<string, mixed> $input */
        $input = $state['input'];
        /** @var array{brackets: array{main: mixed, los: mixed}, groupIds?: array<string, list<?string>>, standings?: array<string, list<mixed>>} $expected */
        $expected = $state['expected'];

        if (null === $input['groups']) {
            /** @var list<array{id: string, seed: bool}> $players */
            $players = $input['players'];
            $entrants = array_map(static fn (array $player): DrawEntrant => new DrawEntrant($player['id'], $player['seed']), $players);
            $layout = GroupDraw::preDrawPositions($entrants);

            foreach (GroupLetter::cases() as $group) {
                self::assertSame($expected['groupIds'][$group->value] ?? null, array_values($layout[$group->value]));
                self::assertSame(
                    $expected['standings'][$group->value] ?? null,
                    array_map(GoldenFixtures::standingRowToFixture(...), StandingsCalculator::calculate($layout[$group->value], [])),
                );
            }
        }

        self::assertSame($expected['brackets']['main'], GoldenFixtures::bracketToFixture(GoldenFixtures::bracket($input, BracketType::Main)));
        self::assertSame($expected['brackets']['los'], GoldenFixtures::bracketToFixture(GoldenFixtures::bracket($input, BracketType::Losers)));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function quirks(): iterable
    {
        /** @var array{cases: list<array<string, mixed>>} $fixture */
        $fixture = GoldenFixtures::load('bracket-quirks.json');
        foreach ($fixture['cases'] as $case) {
            yield (string) $case['name'] => [$case];
        }
    }

    /**
     * The resolver reads any stored state like the prototype; the command handlers refuse to create these states.
     *
     * @param array<string, mixed> $case
     */
    #[DataProvider('quirks')]
    public function testBracketQuirksAreReplicated(array $case): void
    {
        /** @var array<string, mixed> $input */
        $input = $case['input'];
        /** @var array{brackets: array{main: array{matches: array<string, mixed>, champion: ?string, thirdPlace: ?string}}} $expected */
        $expected = $case['expected'];
        $actual = GoldenFixtures::bracketToFixture(GoldenFixtures::bracket($input, BracketType::Main));
        /** @var array<string, mixed> $actualMatches */
        $actualMatches = $actual['matches'];

        foreach ($expected['brackets']['main']['matches'] as $key => $match) {
            self::assertSame($match, $actualMatches[$key], 'Match '.$key);
        }
        self::assertSame($expected['brackets']['main']['champion'], $actual['champion']);
        self::assertSame($expected['brackets']['main']['thirdPlace'], $actual['thirdPlace']);
    }

    public function testDownstreamClearingMatchesPrototype(): void
    {
        /** @var array{map: array<string, list<string>>} $fixture */
        $fixture = GoldenFixtures::load('downstream-clearing.json');

        foreach (BracketKey::cases() as $key) {
            self::assertSame(
                $fixture['map'][$key->value],
                array_map(static fn (BracketKey $downstream): string => $downstream->value, BracketClearing::downstreamOf($key)),
                'Downstream of '.$key->value,
            );
        }
    }

    public function testDownstreamClearingSimulationsMatchPrototype(): void
    {
        /** @var array{startKeys: list<string>, simulations: array<string, array{keysAfterResave: list<string>, keysAfterDelete: list<string>}>} $fixture */
        $fixture = GoldenFixtures::load('downstream-clearing.json');

        foreach ($fixture['simulations'] as $keyValue => $simulation) {
            $key = BracketKey::from($keyValue);
            $cleared = array_map(static fn (BracketKey $downstream): string => $downstream->value, BracketClearing::downstreamOf($key));
            $afterResave = array_values(array_diff($fixture['startKeys'], $cleared));
            $afterDelete = array_values(array_diff($afterResave, [$keyValue]));

            self::assertSame($simulation['keysAfterResave'], $afterResave, 'Re-save '.$keyValue);
            self::assertSame($simulation['keysAfterDelete'], $afterDelete, 'Delete '.$keyValue);
        }
    }
}
