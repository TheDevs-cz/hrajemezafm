<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Exception\InvalidScore;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketResult;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\Score;
use App\Tournament\TieWinner;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class ValueObjectsTest extends TestCase
{
    #[TestWith([-1, 0])]
    #[TestWith([0, -1])]
    public function testScoreRejectsNegativeGoals(int $home, int $away): void
    {
        $this->expectException(InvalidScore::class);
        $this->expectExceptionMessage('Zadej skóre obou hráčů.');

        new Score($home, $away);
    }

    public function testBracketResultRejectsNegativeGoals(): void
    {
        $this->expectException(InvalidScore::class);

        new BracketResult(-1, 2);
    }

    public function testBracketWinner(): void
    {
        self::assertTrue(new BracketResult(2, 1)->homeWins());
        self::assertFalse(new BracketResult(1, 2, TieWinner::Home)->homeWins());
        self::assertTrue(new BracketResult(2, 2, TieWinner::Home)->homeWins());
        self::assertFalse(new BracketResult(2, 2, TieWinner::Away)->homeWins());
        self::assertFalse(new BracketResult(2, 2)->homeWins(), 'Prototype parity: a draw without a tie winner advances the away side.');
        self::assertTrue(new BracketResult(2, 2)->isDraw());
    }

    public function testGameLabels(): void
    {
        self::assertSame('FIFA Cup (FC)', Game::Fifa->label());
        self::assertSame('NHL Cup', Game::Nhl->label());
        self::assertSame('FIFA Cup', Game::Fifa->shortLabel());
        self::assertSame(15, Game::Fifa->matchMinutes());
        self::assertSame(20, Game::Nhl->matchMinutes());
        self::assertSame('Stanice NHL', Game::Nhl->stationLabel());
    }

    public function testGroupLetter(): void
    {
        self::assertSame(GroupLetter::C, GroupLetter::fromIndex(2));
        self::assertSame(2, GroupLetter::C->index());
        self::assertSame(4, GroupLetter::D->number());

        $this->expectException(\InvalidArgumentException::class);
        GroupLetter::fromIndex(4);
    }

    public function testBracketNames(): void
    {
        self::assertSame('Čtvrtfinále 3', BracketKey::Q3->name(BracketType::Main));
        self::assertSame('Semifinále 2', BracketKey::S2->name(BracketType::Losers));
        self::assertSame('Finále', BracketKey::F->name(BracketType::Main));
        self::assertSame('Finále poražených', BracketKey::F->name(BracketType::Losers));
        self::assertSame('O 3. místo', BracketKey::T->name(BracketType::Losers));
        self::assertSame('Semifinále', BracketKey::S1->roundLabel());
        self::assertSame(3, BracketKey::T->round());
        self::assertSame('Finále', BracketKey::T->roundLabel());
        self::assertSame(3, BracketType::Losers->firstRank());
        self::assertSame('Pavouk poražených', BracketType::Losers->label());
    }
}
