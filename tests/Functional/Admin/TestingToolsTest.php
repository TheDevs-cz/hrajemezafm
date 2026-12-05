<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Tournament\Game;

final class TestingToolsTest extends AdminWebTestCase
{
    public function testHelpersClickThroughATournament(): void
    {
        $this->signIn();
        $crawler = $this->get('/admin/testovani?hra=nhl');
        self::assertSelectorTextContains('.a-lead', 'Platí pro právě vybranou soutěž (NHL Cup). Na ostrém webu nebudou.');

        $crawler = $this->press($crawler, 'Vyplnit náhodné výsledky skupin');
        $this->assertFlash('Nejdřív rozlosuj skupiny.', 'error');

        $crawler = $this->press($crawler, 'Doplnit demo hráče do 24');
        $this->assertFlash('Doplněno demo hráčů do 24.');
        self::assertSame(24, $this->playerCount(Game::Nhl));

        $crawler = $this->press($crawler, 'Označit všechny jako zaplacené');
        $this->assertFlash('Všichni hráči jsou označení jako zaplacení.');
        self::assertSame(24, $this->dashboard()->stats(Game::Nhl)->paid);

        $crawler = $this->press($crawler, 'Vyplnit náhodné výsledky pavouků');
        $this->assertFlash('Nejdřív uzavři skupiny (záložka Výsledky).', 'error');

        $this->press($this->get('/admin/losovani?hra=nhl'), 'Automaticky rozlosovat');
        $crawler = $this->press($this->get('/admin/testovani?hra=nhl'), 'Vyplnit náhodné výsledky skupin');
        $this->assertFlash('Všech 60 zápasů má náhodný výsledek.');
        self::assertSelectorTextSame('.a-stat--played dd', '60/60');

        $this->press($this->get('/admin/vysledky?hra=nhl'), 'Odehrány základní skupiny → nasadit do pavouků');
        $crawler = $this->press($this->get('/admin/testovani?hra=nhl'), 'Vyplnit náhodné výsledky pavouků');
        $this->assertFlash('Oba pavouky mají náhodné výsledky.');
        self::assertNotNull($this->dashboard()->brackets(Game::Nhl)->main->champion);

        $crawler = $this->client->click($crawler->selectLink('Obnovit výchozí stav (smaže všechna data)')->link());
        self::assertSelectorTextSame('#obnovit .a-confirm', 'Smazat všechny hráče, výsledky i partnery?');
        self::assertSame(24, $this->playerCount(Game::Nhl));

        $this->press($crawler, 'Ano, obnovit');
        $this->assertFlash('Data jsou obnovená do výchozího stavu.');
        self::assertSame(0, $this->playerCount(Game::Nhl));
    }

    public function testUnknownActionIsNotFound(): void
    {
        $this->signIn();
        $token = $this->csrfToken($this->get('/admin/testovani'));

        $this->client->request('POST', '/admin/testovani', ['akce' => 'smazat-vse', '_token' => $token]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testEveryTestingRouteIsNotFoundWithoutTestTools(): void
    {
        self::ensureKernelShutdown();
        $previous = [$_ENV['APP_TEST_TOOLS'] ?? null, $_SERVER['APP_TEST_TOOLS'] ?? null];
        $_ENV['APP_TEST_TOOLS'] = $_SERVER['APP_TEST_TOOLS'] = '0';
        try {
            $this->client = self::createClient();
            $this->signIn();

            $crawler = $this->get('/admin');
            self::assertNotContains('Testování', $crawler->filter('.a-tab')->each(static fn ($tab): string => $tab->text()));
            $token = $this->csrfToken($this->get('/admin/nastaveni'));

            foreach ([['GET', '/admin/testovani'], ['POST', '/admin/testovani'], ['GET', '/admin/testovani/obnovit'], ['POST', '/admin/testovani/obnovit']] as [$method, $url]) {
                $this->client->request($method, $url, ['akce' => 'hraci', '_token' => $token]);
                self::assertResponseStatusCodeSame(404, $method.' '.$url);
            }
            self::assertSame(0, $this->playerCount());
        } finally {
            [$_ENV['APP_TEST_TOOLS'], $_SERVER['APP_TEST_TOOLS']] = $previous;
            self::ensureKernelShutdown();
        }
    }
}
