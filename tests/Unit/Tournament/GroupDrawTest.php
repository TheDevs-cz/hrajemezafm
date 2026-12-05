<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Exception\DrawRequiresExactly24Players;
use App\Tournament\DrawEntrant;
use App\Tournament\GroupDraw;
use App\Tournament\GroupLetter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Structural invariants of the prototype draw (tests/Fixtures/golden/draw-invariants.json), checked over many seeds.
 * The prototype's Math.random sequence is not portable, so random outputs are not compared.
 */
final class GroupDrawTest extends TestCase
{
    private const int RUNS = 200;

    /**
     * @return iterable<string, array{list<string>, list<string>, array<string, ?string>, list<string>}>
     */
    public static function variants(): iterable
    {
        /** @var array{variants: array<string, array{playersArrayOrder: list<string>, seedFlagged: list<string>, invariants: array{slot0ByGroup: array<string, ?string>, restDealtToGroupsInOrder: list<string>}}>} $fixture */
        $fixture = GoldenFixtures::load('draw-invariants.json');
        foreach ($fixture['variants'] as $name => $variant) {
            yield $name => [
                $variant['playersArrayOrder'],
                $variant['seedFlagged'],
                $variant['invariants']['slot0ByGroup'],
                $variant['invariants']['restDealtToGroupsInOrder'],
            ];
        }
    }

    /**
     * @param list<string>           $players
     * @param list<string>           $seeds
     * @param array<string, ?string> $slot0ByGroup
     * @param list<string>           $dealOrder    group that receives the i-th shuffled player
     */
    #[DataProvider('variants')]
    public function testDrawKeepsPrototypeInvariants(array $players, array $seeds, array $slot0ByGroup, array $dealOrder): void
    {
        $entrants = array_map(static fn (string $id): DrawEntrant => new DrawEntrant($id, in_array($id, $seeds, true)), $players);
        $placedSeeds = array_values(array_filter($slot0ByGroup));
        $shuffled = array_values(array_diff($players, $placedSeeds));
        $groupsVisited = [];

        for ($seed = 1; $seed <= self::RUNS; ++$seed) {
            $groups = GroupDraw::draw($entrants, new Randomizer(new Mt19937($seed)));

            self::assertSame(['A', 'B', 'C', 'D'], array_keys($groups));
            foreach ($groups as $letter => $members) {
                self::assertCount(GroupDraw::GROUP_SIZE, $members);
                if (null !== $slot0ByGroup[$letter]) {
                    self::assertSame($slot0ByGroup[$letter], $members[0], 'Seed at position 1 of '.$letter);
                }
            }

            $all = array_merge(...array_values($groups));
            sort($all);
            $expectedPlayers = $players;
            sort($expectedPlayers);
            self::assertSame($expectedPlayers, $all, 'Every player exactly once');

            // Read the groups back in the deal order: the result must be a permutation of the non-placed players.
            $next = array_map(static fn (?string $seedId): int => null === $seedId ? 0 : 1, $slot0ByGroup);
            $dealt = [];
            foreach ($dealOrder as $letter) {
                $dealt[] = $groups[$letter][$next[$letter]++];
            }
            $sortedDealt = $dealt;
            sort($sortedDealt);
            $sortedShuffled = $shuffled;
            sort($sortedShuffled);
            self::assertSame($sortedShuffled, $sortedDealt, 'Deal order '.implode('', $dealOrder));

            foreach ($groups as $letter => $members) {
                foreach ($members as $playerId) {
                    $groupsVisited[$playerId][$letter] = true;
                }
            }
        }

        foreach ($shuffled as $playerId) {
            self::assertCount(4, $groupsVisited[$playerId], $playerId.' landed in every group at least once');
        }
    }

    public function testSameSeedGivesSameDraw(): void
    {
        $entrants = self::entrants(24);

        self::assertSame(
            GroupDraw::draw($entrants, new Randomizer(new Mt19937(42))),
            GroupDraw::draw($entrants, new Randomizer(new Mt19937(42))),
        );
        self::assertNotSame(
            GroupDraw::draw($entrants, new Randomizer(new Mt19937(42))),
            GroupDraw::draw($entrants, new Randomizer(new Mt19937(43))),
        );
    }

    #[TestWith([0])]
    #[TestWith([23])]
    #[TestWith([25])]
    public function testDrawNeedsExactly24Players(int $count): void
    {
        $this->expectException(DrawRequiresExactly24Players::class);
        $this->expectExceptionMessage('Losovat jde, až bude přihlášeno přesně 24 hráčů.');

        GroupDraw::draw(self::entrants($count), new Randomizer(new Mt19937(1)));
    }

    public function testPreDrawPositionsShowFirstFourSeedsInRegistrationOrder(): void
    {
        $entrants = [
            new DrawEntrant('p1', false),
            new DrawEntrant('p2', true),
            new DrawEntrant('p3', true),
            new DrawEntrant('p4', false),
            new DrawEntrant('p5', true),
        ];

        $layout = GroupDraw::preDrawPositions($entrants);

        self::assertSame([1 => 'p2', 2 => null, 3 => null, 4 => null, 5 => null, 6 => null], $layout[GroupLetter::A->value]);
        self::assertSame('p3', $layout[GroupLetter::B->value][1]);
        self::assertSame('p5', $layout[GroupLetter::C->value][1]);
        self::assertNull($layout[GroupLetter::D->value][1]);
    }

    /**
     * @return list<DrawEntrant>
     */
    private static function entrants(int $count): array
    {
        $entrants = [];
        for ($i = 1; $i <= $count; ++$i) {
            $entrants[] = new DrawEntrant(sprintf('p%02d', $i), $i <= 4);
        }

        return $entrants;
    }
}
