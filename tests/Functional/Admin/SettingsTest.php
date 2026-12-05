<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Tournament\Game;

final class SettingsTest extends AdminWebTestCase
{
    public function testCloseAndOpenTheRegistration(): void
    {
        $this->signIn();
        $crawler = $this->get('/admin/nastaveni');
        self::assertSelectorTextContains('.a-setting-state', 'Registrace je otevřená.');

        $crawler = $this->press($crawler, 'Uzavřít registraci');
        $this->assertFlash('Registrace je uzavřená, formulář na webu se skryl.');
        self::assertSelectorTextContains('.a-setting-state', 'Registrace je uzavřená.');
        self::assertFalse($this->dashboard()->edition()->registrationOpen);

        $this->press($crawler, 'Otevřít registraci');
        $this->assertFlash('Registrace je otevřená, na webu jde znovu přihlásit.');
        self::assertTrue($this->dashboard()->edition()->registrationOpen);
    }

    public function testAnonymiseNeedsTheEditionName(): void
    {
        $this->signIn();
        $this->demo()->fillPlayers(Game::Fifa);
        $edition = $this->dashboard()->edition()->name;

        $crawler = $this->press($this->get('/admin/nastaveni'), 'Smazat osobní údaje hráčů', ['potvrzeni' => 'ano']);
        $this->assertFlash('Pro potvrzení přepiš přesně název edice.', 'error');
        self::assertSame('Demo Hráč 1', $this->dashboard()->players(Game::Fifa)[0]->fullName);

        $this->press($crawler, 'Smazat osobní údaje hráčů', ['potvrzeni' => $edition]);
        $this->assertFlash('Osobní údaje 24 hráčů jsou smazané. Přezdívky, týmy a výsledky zůstaly.');
        $row = $this->dashboard()->players(Game::Fifa)[0];
        self::assertTrue($row->anonymized);
        self::assertNull($row->email);

        $this->get('/admin');
        self::assertSelectorTextSame('.a-player__person .a-muted', 'Osobní údaje smazané');
    }
}
