<?php

declare(strict_types=1);

namespace App\Tests\Integration\Query;

use App\Command\MarkPlayerPaid\MarkPlayerPaidCommand;
use App\Command\RecordBracketResult\RecordBracketResultCommand;
use App\Query\PublicTournamentQuery;
use App\Query\View\TeamState;
use App\Tests\Support\IntegrationTestCase;
use App\Tests\Support\TournamentBuilder;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\TieWinner;

final class PublicTournamentQueryTest extends IntegrationTestCase
{
    public function testEmptyEdition(): void
    {
        $fifa = $this->query()->overview(Game::Fifa);

        self::assertSame('Zimní edice 2027', $fifa->edition->name);
        self::assertSame('2027-01-16', $fifa->edition->eventDate->format('Y-m-d'));
        self::assertSame(350, $fifa->edition->entryFeeCzk);
        self::assertTrue($fifa->edition->registrationOpen);
        self::assertSame(24, $fifa->freeTeamCount);
        self::assertSame('Zbývá 24 klubů', $fifa->freeTeamsLabel);
        self::assertSame(0, $fifa->playerCount);
        self::assertFalse($fifa->full);
        self::assertSame(['★★★★★  5 hvězdiček', '★★★★½  4,5 hvězdičky'], array_map(static fn ($section): string => $section->heading, $fifa->teamSections));
        self::assertSame('Paris Saint-Germain', $fifa->teamSections[0]->teams[0]->emblem->name);
        self::assertSame('images/teams/fifa-PSG.png', $fifa->teamSections[0]->teams[0]->emblem->logo);
        self::assertCount(4, $fifa->groups);
        self::assertFalse($fifa->groups[0]->drawn);
        self::assertSame('Čtvrtfinále 1', $fifa->mainBracket->match(BracketKey::Q1)->name);
        self::assertSame('1. místo (A)', $fifa->mainBracket->match(BracketKey::Q1)->home->label);

        $nhl = $this->query()->overview(Game::Nhl);
        self::assertSame(['ATLANTIC', 'METROPOLITAN', 'CENTRAL', 'PACIFIC'], array_map(static fn ($section): string => $section->heading, $nhl->teamSections));
        self::assertSame(32, $nhl->freeTeamCount);
        self::assertSame('Zbývá 32 týmů', $nhl->freeTeamsLabel);
        self::assertSame('3. místo (A)', $nhl->losersBracket->match(BracketKey::Q1)->home->label);
    }

    public function testTeamStatesAndFreeTeams(): void
    {
        $this->tournament()->register(Game::Fifa, 'RMA');
        $paid = $this->tournament()->register(Game::Fifa, 'BAR');
        $this->dispatchCommand(new MarkPlayerPaidCommand($paid));
        $this->dispatchCommand(TournamentBuilder::registration(Game::Fifa, ['customTeam' => true, 'customTeamName' => 'Baník Ostrava']));

        $overview = $this->query()->overview(Game::Fifa);
        $states = [];
        foreach ($overview->teamSections as $section) {
            foreach ($section->teams as $tile) {
                $states[$tile->code] = $tile->state;
            }
        }

        self::assertSame(TeamState::Reserved, $states['RMA']);
        self::assertSame(TeamState::Paid, $states['BAR']);
        self::assertSame(TeamState::Free, $states['PSG']);
        self::assertSame(22, $overview->freeTeamCount);
        self::assertSame('Zbývá 22 klubů', $overview->freeTeamsLabel);
        self::assertSame(3, $overview->playerCount);
        self::assertNotContains('RMA', array_map(static fn ($team): string => $team->code, $this->query()->freeTeams(Game::Fifa)));
    }

    public function testFreeTeamsLabelPlurals(): void
    {
        $this->tournament()->fill(Game::Fifa, 21);
        self::assertSame('Zbývají 3 kluby', $this->query()->overview(Game::Fifa)->freeTeamsLabel);

        $this->tournament()->fill(Game::Fifa, 2);
        self::assertSame('Zbývá 1 klub', $this->query()->overview(Game::Fifa)->freeTeamsLabel);
    }

    public function testSeedsAppearBeforeTheDrawAndPlayersAfter(): void
    {
        $players = $this->tournament()->fill(Game::Fifa);
        $this->tournament()->seed(Game::Fifa, $players[7]);

        $before = $this->query()->overview(Game::Fifa);
        self::assertSame($players[7]->toRfc4122(), $before->groups[0]->rows[0]->player?->id);
        self::assertNull($before->groups[0]->rows[1]->player);
        self::assertTrue($before->full);

        $this->tournament()->draw(Game::Fifa);
        $after = $this->query()->overview(Game::Fifa);
        self::assertTrue($after->groups[0]->drawn);
        foreach ($after->groups as $group) {
            self::assertCount(6, array_filter($group->rows, static fn ($row): bool => null !== $row->player));
        }
    }

    public function testGroupDetail(): void
    {
        $this->tournament()->fill(Game::Nhl);
        $this->tournament()->draw(Game::Nhl);
        $this->tournament()->playGroups(Game::Nhl, static fn (GroupLetter $group, int $match): array => 1 === $match ? [3, 1] : [0, 0]);

        $detail = $this->query()->groupDetail(Game::Nhl, GroupLetter::C);

        self::assertSame('Stanice NHL 3', $detail->station);
        self::assertSame(20, $detail->matchMinutes);
        self::assertCount(5, $detail->rounds);
        self::assertCount(3, $detail->rounds[0]->matches);
        $first = $detail->rounds[0]->matches[0];
        self::assertSame(1, $first->number);
        self::assertSame(3, $first->score?->home);
        self::assertSame($first->home->player?->nickname, $detail->table->rows[0]->player?->nickname);
        // Winner of match 1 (3:1) and four draws: 3 + 4 = 7 points.
        self::assertSame(7, $detail->table->rows[0]->points);
        self::assertSame(5, $detail->table->rows[0]->played);
    }

    public function testBracketBoardShowsChampionAndTieBreak(): void
    {
        $this->tournament()->closedGroups(Game::Fifa);
        foreach ([BracketKey::Q1, BracketKey::Q2, BracketKey::Q3, BracketKey::Q4, BracketKey::S1, BracketKey::S2, BracketKey::T] as $key) {
            $this->dispatchCommand(new RecordBracketResultCommand(Game::Fifa, BracketType::Main, $key, 1, 0, null));
        }
        $this->dispatchCommand(new RecordBracketResultCommand(Game::Fifa, BracketType::Main, BracketKey::F, 2, 2, TieWinner::Away));

        $board = $this->query()->overview(Game::Fifa)->mainBracket;
        $final = $board->match(BracketKey::F);

        self::assertTrue($final->played);
        self::assertTrue($final->away->wonOnTieBreak);
        self::assertTrue($final->away->winner);
        self::assertFalse($final->home->winner);
        self::assertSame($final->away->player?->id, $board->champion?->id);
        self::assertSame($board->match(BracketKey::T)->home->player?->id, $board->thirdPlace?->id);
        self::assertCount(4, $board->round(1));
    }

    public function testPartnersOfEmptyEdition(): void
    {
        $partners = $this->query()->partners();

        self::assertNull($partners->title);
        self::assertSame([], $partners->partners);
    }

    private function query(): PublicTournamentQuery
    {
        return $this->serviceOf(PublicTournamentQuery::class);
    }
}
