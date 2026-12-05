<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\DeleteBracketResult\DeleteBracketResultCommand;
use App\Command\RecordBracketResult\RecordBracketResultCommand;
use App\Exception\BracketMatchNotReady;
use App\Exception\GroupsNotClosed;
use App\Exception\InvalidScore;
use App\Exception\TieWinnerRequired;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\TieWinner;

final class BracketResultsTest extends IntegrationTestCase
{
    public function testBracketNeedsClosedGroups(): void
    {
        $this->tournament()->fill(Game::Nhl);
        $this->tournament()->draw(Game::Nhl);

        $this->assertFails(fn () => $this->record(BracketKey::Q1, 1, 0), GroupsNotClosed::class, 'Nejdřív uzavři skupiny (záložka Výsledky).');
    }

    public function testMatchNeedsBothParticipants(): void
    {
        $this->tournament()->closedGroups(Game::Nhl);

        $this->assertFails(fn () => $this->record(BracketKey::S1, 1, 0), BracketMatchNotReady::class);
    }

    public function testDrawNeedsTheTieBreakWinner(): void
    {
        $this->tournament()->closedGroups(Game::Nhl);

        $this->assertFails(fn () => $this->record(BracketKey::Q1, 2, 2), TieWinnerRequired::class, 'Při remíze vyber, kdo vyhrál prodloužení nebo penalty.');
        $this->assertFails(fn () => $this->record(BracketKey::Q1, null, 2), InvalidScore::class);

        $this->record(BracketKey::Q1, 2, 2, TieWinner::Away);
        $q1 = $this->competition(Game::Nhl)->bracket(BracketType::Main)->match(BracketKey::Q1);
        self::assertSame(TieWinner::Away, $q1->result?->tieWinner);
        self::assertSame($q1->away->playerId, $q1->winnerId);
    }

    public function testDecisiveResultDropsATieWinner(): void
    {
        $this->tournament()->closedGroups(Game::Nhl);

        $this->record(BracketKey::Q2, 3, 1, TieWinner::Away);

        $q2 = $this->competition(Game::Nhl)->bracket(BracketType::Main)->match(BracketKey::Q2);
        self::assertNull($q2->result?->tieWinner);
        self::assertSame($q2->home->playerId, $q2->winnerId);
    }

    public function testFullBracketCrownsTheChampionAndChangesClearDownstream(): void
    {
        $this->tournament()->closedGroups(Game::Nhl);
        foreach ([BracketKey::Q1, BracketKey::Q2, BracketKey::Q3, BracketKey::Q4, BracketKey::S1, BracketKey::S2, BracketKey::F, BracketKey::T] as $key) {
            $this->record($key, 2, 1);
        }

        $bracket = $this->competition(Game::Nhl)->bracket(BracketType::Main);
        self::assertSame($bracket->match(BracketKey::F)->home->playerId, $bracket->champion);
        self::assertSame($bracket->match(BracketKey::T)->home->playerId, $bracket->thirdPlace);

        // Re-saving q1 (even unchanged) clears s1, f and t but keeps s2.
        $this->record(BracketKey::Q1, 2, 1);
        $this->assertStoredKeys(['q1', 'q2', 'q3', 'q4', 's2']);

        $this->record(BracketKey::S1, 0, 3);
        $this->record(BracketKey::F, 1, 0);
        $this->record(BracketKey::T, 1, 0);

        // Deleting s2 clears f and t.
        $this->dispatchCommand(new DeleteBracketResultCommand(Game::Nhl, BracketType::Main, BracketKey::S2));
        $this->assertStoredKeys(['q1', 'q2', 'q3', 'q4', 's1']);
        self::assertNull($this->competition(Game::Nhl)->bracket(BracketType::Main)->champion);
    }

    public function testBracketsAreIndependent(): void
    {
        $this->tournament()->closedGroups(Game::Nhl);
        $this->record(BracketKey::Q1, 1, 0);
        $this->dispatchCommand(new RecordBracketResultCommand(Game::Nhl, BracketType::Losers, BracketKey::Q1, 0, 4, null));

        $this->dispatchCommand(new DeleteBracketResultCommand(Game::Nhl, BracketType::Losers, BracketKey::Q1));

        $competition = $this->competition(Game::Nhl);
        self::assertNotNull($competition->bracket(BracketType::Main)->match(BracketKey::Q1)->result);
        self::assertNull($competition->bracket(BracketType::Losers)->match(BracketKey::Q1)->result);
    }

    private function record(BracketKey $key, ?int $home, ?int $away, ?TieWinner $tieWinner = null): void
    {
        $this->dispatchCommand(new RecordBracketResultCommand(Game::Nhl, BracketType::Main, $key, $home, $away, $tieWinner));
    }

    /**
     * @param list<string> $keys
     */
    private function assertStoredKeys(array $keys): void
    {
        $stored = [];
        foreach ($this->competition(Game::Nhl)->bracket(BracketType::Main)->matches as $key => $match) {
            if (null !== $match->result) {
                $stored[] = $key;
            }
        }

        self::assertSame($keys, $stored);
    }
}
