<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\CancelDraw\CancelDrawCommand;
use App\Command\DrawGroups\DrawGroupsCommand;
use App\Exception\CompetitionAlreadyDrawn;
use App\Exception\CompetitionNotDrawn;
use App\Exception\DrawRequiresExactly24Players;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Game;
use App\Tournament\GroupLetter;

final class DrawGroupsTest extends IntegrationTestCase
{
    public function testDrawNeedsExactly24Players(): void
    {
        $this->tournament()->fill(Game::Fifa, 23);

        $this->assertFails(fn () => $this->dispatchCommand(new DrawGroupsCommand(Game::Fifa)), DrawRequiresExactly24Players::class);
        self::assertFalse($this->competition(Game::Fifa)->isDrawn());
    }

    public function testSeedsTakePositionOneInRegistrationOrderAndEveryoneIsPlacedOnce(): void
    {
        $players = $this->tournament()->fill(Game::Nhl);
        // Seeded out of registration order: the draw follows registration order, not seeding order.
        foreach ([$players[20], $players[5], $players[11], $players[2]] as $seed) {
            $this->tournament()->seed(Game::Nhl, $seed);
        }

        $this->dispatchCommand(new DrawGroupsCommand(Game::Nhl));

        $competition = $this->competition(Game::Nhl);
        self::assertTrue($competition->isDrawn());
        $expectedSeeds = ['A' => $players[2], 'B' => $players[5], 'C' => $players[11], 'D' => $players[20]];
        $placed = [];
        foreach (GroupLetter::cases() as $letter) {
            $positions = $competition->positions($letter);
            self::assertCount(6, array_filter($positions));
            self::assertSame($expectedSeeds[$letter->value]->toRfc4122(), $positions[1]);
            array_push($placed, ...array_values($positions));
        }
        sort($placed);
        $all = array_map(static fn ($id): string => $id->toRfc4122(), $players);
        sort($all);
        self::assertSame($all, $placed);

        // The other competition is untouched.
        self::assertFalse($this->competition(Game::Fifa)->isDrawn());
    }

    public function testDrawTwiceIsRefused(): void
    {
        $this->tournament()->fill(Game::Fifa);
        $this->tournament()->draw(Game::Fifa);

        $this->assertFails(fn () => $this->dispatchCommand(new DrawGroupsCommand(Game::Fifa)), CompetitionAlreadyDrawn::class);
    }

    public function testCancelDrawWipesSlotsAndResults(): void
    {
        $this->tournament()->fill(Game::Fifa);
        $this->tournament()->draw(Game::Fifa);
        $this->tournament()->playGroups(Game::Fifa, skip: 50);

        $this->dispatchCommand(new CancelDrawCommand(Game::Fifa));

        $competition = $this->competition(Game::Fifa);
        self::assertFalse($competition->isDrawn());
        self::assertSame(0, $competition->playedGroupMatches());
        self::assertSame([], $competition->slotPlayers(GroupLetter::A));

        // A new draw is possible.
        $this->tournament()->draw(Game::Fifa);
        self::assertTrue($this->competition(Game::Fifa)->isDrawn());
    }

    public function testCancelNeedsADraw(): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(new CancelDrawCommand(Game::Fifa)), CompetitionNotDrawn::class);
    }
}
