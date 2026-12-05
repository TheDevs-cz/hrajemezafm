<?php

declare(strict_types=1);

namespace App\Tests\Integration\Query;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Command\MarkPlayerPaid\MarkPlayerPaidCommand;
use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Entity\PlayerStatus;
use App\Query\AdminDashboardQuery;
use App\Query\ExportQuery;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Game;
use App\Tournament\GroupLetter;

final class AdminDashboardQueryTest extends IntegrationTestCase
{
    public function testPlayersAndStats(): void
    {
        $first = $this->tournament()->register(Game::Fifa, 'RMA', ['firstName' => 'Tomáš', 'lastName' => 'Lipina', 'age' => 16, 'parentalConsent' => true]);
        $this->tournament()->register(Game::Fifa, 'BAR');
        $this->dispatchCommand(new MarkPlayerPaidCommand($first));

        $rows = $this->query()->players(Game::Fifa);
        self::assertCount(2, $rows);
        self::assertSame($first->toRfc4122(), $rows[0]->id);
        self::assertSame(1, $rows[0]->number);
        self::assertSame('Tomáš Lipina', $rows[0]->fullName);
        self::assertTrue($rows[0]->minor);
        self::assertSame(PlayerStatus::Paid, $rows[0]->status);
        self::assertSame('RMA', $rows[0]->teamCode);
        self::assertNull($rows[0]->group);

        $stats = $this->query()->stats(Game::Fifa);
        self::assertSame([2, 24, 1, 1, null, 60], [$stats->registered, $stats->capacity, $stats->paid, $stats->reserved, $stats->played, $stats->totalMatches]);

        $options = array_map(static fn ($option): string => $option->code, $this->query()->teamOptions(Game::Fifa, $first));
        self::assertContains('RMA', $options);
        self::assertNotContains('BAR', $options);
        self::assertCount(23, $options);
    }

    public function testDrawStatusNotes(): void
    {
        self::assertSame('Chybí ještě 24 hráčů do 24.', $this->query()->draw(Game::Nhl)->statusNote);

        $players = $this->tournament()->fill(Game::Nhl, 22);
        self::assertSame('Chybí ještě 2 hráči do 24.', $this->query()->draw(Game::Nhl)->statusNote);

        $players = [...$players, ...$this->tournament()->fill(Game::Nhl, 2)];
        $draw = $this->query()->draw(Game::Nhl);
        self::assertTrue($draw->canDraw);
        self::assertFalse($draw->statusOk);
        self::assertSame('Pozor: 24 hráčů ještě nezaplatilo. Losovat jde i tak.', $draw->statusNote);

        foreach (array_slice($players, 1) as $playerId) {
            $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));
        }
        self::assertSame('Pozor: 1 hráč ještě nezaplatil. Losovat jde i tak.', $this->query()->draw(Game::Nhl)->statusNote);

        $this->dispatchCommand(new MarkPlayerPaidCommand($players[0]));
        $draw = $this->query()->draw(Game::Nhl);
        self::assertTrue($draw->statusOk);
        self::assertSame('Všech 24 hráčů je přihlášeno a zaplaceno.', $draw->statusNote);
        self::assertSame('Opravdu zrušit losování?', $draw->cancelConfirmation);
    }

    public function testResultsProgressAndCancelConfirmation(): void
    {
        $this->tournament()->fill(Game::Fifa);
        $this->tournament()->draw(Game::Fifa);
        $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 1, 1, 0));
        $this->dispatchCommand(new RecordGroupResultCommand(Game::Fifa, GroupLetter::A, 2, 1, 0));

        $results = $this->query()->results(Game::Fifa);
        self::assertTrue($results->drawn);
        self::assertSame(2, $results->played);
        self::assertFalse($results->canClose);
        self::assertSame('Zbývá zapsat 58 zápasů.', $results->closeNote);
        self::assertCount(4, $results->groups);
        self::assertSame(3, $results->groups[0]->nextUnplayedAfter(1)?->number);
        self::assertSame('Smažou se i 2 zapsané výsledky. Opravdu?', $this->query()->draw(Game::Fifa)->cancelConfirmation);
        self::assertSame(2, $this->query()->stats(Game::Fifa)->played);
        self::assertNotNull($this->query()->players(Game::Fifa)[0]->group);

        $this->tournament()->playGroups(Game::Fifa, skip: 2);
        $results = $this->query()->results(Game::Fifa);
        self::assertTrue($results->canClose);
        self::assertSame('Všechny zápasy jsou zapsané.', $results->closeNote);
    }

    public function testBracketsBeforeAndAfterClosing(): void
    {
        $this->tournament()->fill(Game::Fifa);
        $this->tournament()->draw(Game::Fifa);
        self::assertFalse($this->query()->brackets(Game::Fifa)->groupsClosed);

        $this->tournament()->playGroups(Game::Fifa);
        $this->dispatchCommand(new CloseGroupsCommand(Game::Fifa));

        $brackets = $this->query()->brackets(Game::Fifa);
        self::assertTrue($brackets->groupsClosed);
        self::assertNotNull($brackets->main->match(BracketKey::Q1)->home->player);
        self::assertTrue($brackets->losers->match(BracketKey::Q4)->ready);
    }

    public function testCsvExports(): void
    {
        $this->tournament()->register(Game::Fifa, 'RMA', ['nickname' => '=cmd', 'email' => 'export@example.test']);
        $this->tournament()->register(Game::Nhl, 'BOS');

        $players = $this->serviceOf(ExportQuery::class)->playersCsv();
        $lines = explode("\n", trim($players));
        self::assertStringStartsWith("\u{FEFF}Soutěž;\"Variabilní symbol\";Přezdívka", $lines[0]);
        self::assertCount(3, $lines);
        self::assertStringContainsString("'=cmd", $lines[1]);
        self::assertStringContainsString('export@example.test', $lines[1]);
        self::assertStringStartsWith('"NHL Cup";2;', $lines[2]);

        self::assertSame(1, substr_count(trim($this->serviceOf(ExportQuery::class)->resultsCsv()), "\n") + 1);
    }

    private function query(): AdminDashboardQuery
    {
        return $this->serviceOf(AdminDashboardQuery::class);
    }
}
