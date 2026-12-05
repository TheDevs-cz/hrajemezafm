<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Exception\DrawRequiresExactly24Players;
use Random\Randomizer;

final readonly class GroupDraw
{
    public const int PLAYER_COUNT = 24;
    public const int GROUP_SIZE = 6;
    public const int MAX_SEEDS = 4;

    /**
     * Entrants come in registration order. The first four seeded entrants take position 1 of A, B, C, D;
     * everybody else (extra seeds included) is shuffled and each is appended to the smallest group
     * (ties go to the lowest letter).
     *
     * @param list<DrawEntrant> $entrants
     *
     * @return array<string, list<string>> player ids by group letter, in position order
     */
    public static function draw(array $entrants, Randomizer $randomizer): array
    {
        if (self::PLAYER_COUNT !== count($entrants)) {
            throw new DrawRequiresExactly24Players();
        }

        $seeds = self::firstSeeds($entrants);
        $rest = [];
        foreach ($entrants as $entrant) {
            if (!in_array($entrant, $seeds, true)) {
                $rest[] = $entrant->playerId;
            }
        }

        for ($i = count($rest) - 1; $i > 0; --$i) {
            $j = $randomizer->getInt(0, $i);
            [$rest[$i], $rest[$j]] = [$rest[$j], $rest[$i]];
        }

        $groups = [];
        foreach (GroupLetter::cases() as $index => $letter) {
            $groups[$letter->value] = isset($seeds[$index]) ? [$seeds[$index]->playerId] : [];
        }

        foreach ($rest as $playerId) {
            $smallest = GroupLetter::A->value;
            foreach ($groups as $letter => $members) {
                if (count($members) < count($groups[$smallest])) {
                    $smallest = $letter;
                }
            }
            $groups[$smallest][] = $playerId;
        }

        return $groups;
    }

    /**
     * Layout shown before the draw: each group holds its seed (seed order A..D) at position 1.
     *
     * @param list<DrawEntrant> $entrants
     *
     * @return array<string, array<int, ?string>>
     */
    public static function preDrawPositions(array $entrants): array
    {
        $seeds = self::firstSeeds($entrants);
        $groups = [];
        foreach (GroupLetter::cases() as $index => $letter) {
            $positions = array_fill(1, self::GROUP_SIZE, null);
            $positions[1] = $seeds[$index]->playerId ?? null;
            $groups[$letter->value] = $positions;
        }

        return $groups;
    }

    /**
     * @param list<DrawEntrant> $entrants
     *
     * @return list<DrawEntrant>
     */
    private static function firstSeeds(array $entrants): array
    {
        return array_slice(array_values(array_filter($entrants, static fn (DrawEntrant $entrant): bool => $entrant->seeded)), 0, self::MAX_SEEDS);
    }
}
