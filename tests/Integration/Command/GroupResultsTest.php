<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Command\DeleteGroupResult\DeleteGroupResultCommand;
use App\Command\RecordBracketResult\RecordBracketResultCommand;
use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Command\ReopenGroups\ReopenGroupsCommand;
use App\Entity\MatchResult;
use App\Exception\CompetitionNotDrawn;
use App\Exception\GroupsAlreadyClosed;
use App\Exception\GroupsIncomplete;
use App\Exception\GroupsNotClosed;
use App\Exception\InvalidScore;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\Score;

final class GroupResultsTest extends IntegrationTestCase
{
    public function testResultsNeedADraw(): void
    {
        $this->assertFails(
            fn () => $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, 1, 0)),
            CompetitionNotDrawn::class,
            'Nejdřív je potřeba rozlosovat skupiny (záložka Losování).',
        );
    }

    public function testRecordUpdateAndDeleteAResult(): void
    {
        $this->signInAs('zapisovatel@example.test');
        $this->drawn();

        $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::B, 7, 2, 2));
        $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::B, 7, 3, 1));

        $competition = $this->competition(Game::Fifa);
        self::assertEquals([7 => new Score(3, 1)], $competition->groupResults(GroupLetter::B));
        self::assertSame(1, $competition->playedGroupMatches());
        $stored = $this->entityManager()->getRepository(MatchResult::class)->findOneBy(['matchKey' => 'B7']);
        self::assertSame('zapisovatel@example.test', $stored?->recordedBy);

        $this->dispatchCommand(new DeleteGroupResultCommand(Game::Fifa, GroupLetter::B, 7));
        self::assertSame(0, $this->competition(Game::Fifa)->playedGroupMatches());
    }

    public function testScoresMustBeEnteredAndNonNegative(): void
    {
        $this->drawn();

        $this->assertFails(fn () => $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, null, 2)), InvalidScore::class, 'Zadej skóre obou hráčů.');
        $this->assertFails(fn () => $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, -1, 2)), InvalidScore::class);
    }

    public function testClosingNeedsAll60Results(): void
    {
        $this->drawn();
        $this->tournament()->playGroups(Game::Fifa, skip: 1);

        $this->assertFails(fn () => $this->dispatchCommand(new CloseGroupsCommand(Game::Fifa)), GroupsIncomplete::class, 'Zbývá zapsat 1 zápas.');

        $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, 0, 0));
        $this->dispatchCommand(new CloseGroupsCommand(Game::Fifa));

        $competition = $this->competition(Game::Fifa);
        self::assertTrue($competition->areGroupsClosed());
        $snapshot = $competition->groupRankingsSnapshot;
        self::assertNotNull($snapshot);
        foreach (GroupLetter::cases() as $letter) {
            $expected = array_map(static fn ($row): ?string => $row->playerId, $competition->standings($letter));
            self::assertSame($expected, $snapshot[$letter->value]);
        }
    }

    public function testClosedGroupsCannotBeEditedOrClosedAgain(): void
    {
        $this->tournament()->closedGroups(Game::Fifa);

        $this->assertFails(fn () => $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, 5, 0)), GroupsAlreadyClosed::class, 'Skupiny jsou uzavřené. Pro opravu je nejdřív znovu otevři.');
        $this->assertFails(fn () => $this->dispatchCommand(new DeleteGroupResultCommand(Game::Fifa, GroupLetter::A, 1)), GroupsAlreadyClosed::class, 'Skupiny jsou uzavřené.');
        $this->assertFails(fn () => $this->dispatchCommand(new CloseGroupsCommand(Game::Fifa)), GroupsAlreadyClosed::class, 'Skupiny jsou už uzavřené.');
    }

    public function testReopenWipesBracketResultsAndTheSnapshot(): void
    {
        $this->tournament()->closedGroups(Game::Fifa);
        $this->dispatchCommand(new RecordBracketResultCommand(Game::Fifa, BracketType::Main, BracketKey::Q1, 2, 1, null));
        $this->dispatchCommand(new RecordBracketResultCommand(Game::Fifa, BracketType::Losers, BracketKey::Q3, 0, 1, null));

        $this->dispatchCommand(new ReopenGroupsCommand(Game::Fifa));

        $competition = $this->competition(Game::Fifa);
        self::assertFalse($competition->areGroupsClosed());
        self::assertNull($competition->groupRankingsSnapshot);
        self::assertSame(60, $this->entityManager()->getRepository(MatchResult::class)->count([]));
        self::assertNull($competition->bracket(BracketType::Main)->match(BracketKey::Q1)->result);
        self::assertNull($competition->bracket(BracketType::Losers)->match(BracketKey::Q3)->result);

        // Results can be corrected again.
        $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, 5, 0));
    }

    public function testReopenNeedsClosedGroups(): void
    {
        $this->drawn();

        $this->assertFails(fn () => $this->dispatchCommand(new ReopenGroupsCommand(Game::Fifa)), GroupsNotClosed::class);
    }

    private function drawn(): void
    {
        $this->tournament()->fill(Game::Fifa);
        $this->tournament()->draw(Game::Fifa);
    }
}
