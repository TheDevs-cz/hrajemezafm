<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use Doctrine\DBAL\ArrayParameterType;

final class DrawTest extends AdminWebTestCase
{
    public function testStatusNotesUseCzechPlurals(): void
    {
        $this->signIn();
        $this->demo()->fillPlayers(Game::Fifa);
        $ids = array_map(static fn ($row): string => $row->id, $this->dashboard()->players(Game::Fifa));

        $this->get('/admin/losovani');
        self::assertSelectorTextSame('.a-draw-note.a-warn', 'Pozor: 8 hráčů ještě nezaplatilo. Losovat jde i tak.');
        self::assertSelectorTextSame('main form button.a-btn', 'Automaticky rozlosovat');

        $this->demo()->payAll(Game::Fifa);
        $this->get('/admin/losovani');
        self::assertSelectorTextSame('.a-draw-note.a-ok', 'Všech 24 hráčů je přihlášeno a zaplaceno.');

        // Removes players cumulatively: 1, then 3, then 5 missing.
        foreach ([1 => 'Chybí ještě 1 hráč do 24.', 3 => 'Chybí ještě 3 hráči do 24.', 5 => 'Chybí ještě 5 hráčů do 24.'] as $missing => $note) {
            $this->connection()->executeStatement('DELETE FROM player WHERE id IN (?)', [\array_slice($ids, 0, $missing)], [ArrayParameterType::STRING]);
            $this->get('/admin/losovani');
            self::assertSelectorTextSame('.a-draw-note.a-warn', $note);
            self::assertSelectorTextSame('.a-btn--off', 'Automaticky rozlosovat');
            self::assertSelectorNotExists('main form button.a-btn');
        }
    }

    public function testDrawAndCancel(): void
    {
        $this->signIn();
        $this->demo()->fillPlayers(Game::Nhl);

        $crawler = $this->press($this->get('/admin/losovani?hra=nhl'), 'Automaticky rozlosovat');

        $this->assertFlash('Hotovo, skupiny jsou rozlosované. Na webu se už ukazují.');
        self::assertSame(['Skupina A', 'Skupina B', 'Skupina C', 'Skupina D'], $crawler->filter('.a-draw-group__name')->each(static fn ($node): string => $node->text()));
        self::assertCount(24, $crawler->filter('.a-draw-row__nick'));
        self::assertSelectorTextSame('.a-stat--played dd', '0/60');

        $this->dispatch(new RecordGroupResultCommand(Game::Nhl, GroupLetter::A, 1, 3, 2));
        $this->dispatch(new RecordGroupResultCommand(Game::Nhl, GroupLetter::B, 1, 0, 0));

        $crawler = $this->get('/admin/losovani/zrusit?hra=nhl');
        self::assertSelectorTextSame('.a-confirm', 'Smažou se i 2 zapsané výsledky. Opravdu?');

        $this->press($crawler, 'Ano, zrušit');
        $this->assertFlash('Losování je zrušené.');
        self::assertSelectorTextSame('.a-stat--played dd', '—');
        self::assertNull($this->dashboard()->stats(Game::Nhl)->played);
    }

    public function testCancelConfirmationWithoutResults(): void
    {
        $this->signIn();
        $this->drawn();

        $this->get('/admin/losovani/zrusit');

        self::assertSelectorTextSame('.a-confirm', 'Opravdu zrušit losování?');
    }

    public function testDrawNeeds24Players(): void
    {
        $this->signIn();
        $this->demo()->fillPlayers(Game::Fifa);
        $crawler = $this->get('/admin/losovani');
        $this->connection()->executeStatement('DELETE FROM player WHERE id = (SELECT id FROM player ORDER BY created_at DESC LIMIT 1)');

        $this->press($crawler, 'Automaticky rozlosovat');

        $this->assertFlash('Losovat jde, až bude přihlášeno přesně 24 hráčů.', 'error');
        self::assertNull($this->dashboard()->stats(Game::Fifa)->played);
    }
}
