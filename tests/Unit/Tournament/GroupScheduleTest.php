<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Tournament\GroupSchedule;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class GroupScheduleTest extends TestCase
{
    public function testEveryPositionPlaysOncePerRound(): void
    {
        $byRound = [];
        foreach (GroupSchedule::matches() as $match) {
            $byRound[$match->round][] = $match->homePosition;
            $byRound[$match->round][] = $match->awayPosition;
        }

        self::assertSame([1, 2, 3, 4, 5], array_keys($byRound));
        foreach ($byRound as $positions) {
            sort($positions);
            self::assertSame([1, 2, 3, 4, 5, 6], $positions);
        }
    }

    public function testEveryPairMeetsExactlyOnceAndPositionOneIsAlwaysHome(): void
    {
        $pairs = [];
        foreach (GroupSchedule::matches() as $index => $match) {
            self::assertSame($index + 1, $match->number);
            $pair = [min($match->homePosition, $match->awayPosition), max($match->homePosition, $match->awayPosition)];
            $pairs[] = implode('-', $pair);
            if (1 === $pair[0]) {
                self::assertSame(1, $match->homePosition);
            }
        }

        self::assertCount(GroupSchedule::MATCH_COUNT, $pairs);
        self::assertCount(GroupSchedule::MATCH_COUNT, array_unique($pairs));
    }

    public function testFixedPairsFromTheSpecification(): void
    {
        $pairs = array_map(static fn ($match): string => $match->homePosition.'–'.$match->awayPosition, GroupSchedule::matches());

        self::assertSame(['1–6', '2–5', '3–4', '1–5', '6–4', '2–3', '1–4', '5–3', '6–2', '1–3', '4–2', '5–6', '1–2', '3–6', '4–5'], $pairs);
    }

    public function testMatchByNumber(): void
    {
        $match = GroupSchedule::match(8);

        self::assertSame(3, $match->round);
        self::assertSame(5, $match->homePosition);
        self::assertSame(3, $match->awayPosition);
    }

    #[TestWith([0])]
    #[TestWith([16])]
    public function testMatchNumberOutOfRange(int $number): void
    {
        $this->expectException(\InvalidArgumentException::class);

        GroupSchedule::match($number);
    }
}
