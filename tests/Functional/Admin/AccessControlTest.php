<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Entity\AdminUser;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;

final class AccessControlTest extends AdminWebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adminOnlyRequests(): iterable
    {
        $player = '/admin/hraci/0193a1c4-8a7e-7cc3-9a4b-3f1d2e3c4b5a';
        yield 'edit player' => ['GET', $player.'/upravit'];
        yield 'save player' => ['POST', $player.'/upravit'];
        yield 'delete player confirmation' => ['GET', $player.'/smazat'];
        yield 'delete player' => ['POST', $player.'/smazat'];
        yield 'payment' => ['POST', $player.'/platba'];
        yield 'export players' => ['GET', '/admin/export/hraci.csv'];
        yield 'export results' => ['GET', '/admin/export/vysledky.csv'];
        yield 'draw tab' => ['GET', '/admin/losovani'];
        yield 'draw' => ['POST', '/admin/losovani'];
        yield 'cancel draw' => ['POST', '/admin/losovani/zrusit'];
        yield 'reopen groups' => ['POST', '/admin/vysledky/otevrit'];
        yield 'partners tab' => ['GET', '/admin/partneri'];
        yield 'add partner' => ['POST', '/admin/partneri'];
        yield 'settings tab' => ['GET', '/admin/nastaveni'];
        yield 'registration toggle' => ['POST', '/admin/nastaveni/registrace'];
        yield 'anonymise' => ['POST', '/admin/nastaveni/anonymizace'];
        yield 'payment details' => ['POST', '/admin/nastaveni/platebni-udaje'];
        yield 'send payment details confirmation' => ['GET', '/admin/nastaveni/platebni-udaje/odeslat'];
        yield 'send payment details' => ['POST', '/admin/nastaveni/platebni-udaje/odeslat'];
        yield 'testing tab' => ['GET', '/admin/testovani'];
        yield 'testing reset' => ['POST', '/admin/testovani/obnovit'];
    }

    #[DataProvider('adminOnlyRequests')]
    public function testAnonymousVisitorIsSentToTheLogin(string $method, string $url): void
    {
        $this->client->request($method, $url);

        self::assertResponseRedirects('http://localhost/prihlaseni');
    }

    public function testAnonymousVisitorIsSentToTheLoginFromTheScorerTabs(): void
    {
        foreach (['/admin', '/admin/vysledky', '/admin/pavouk', '/admin/vysledky/A/1', '/admin/pavouk/main/q1'] as $url) {
            $this->client->request(str_contains($url, '/A/') || str_contains($url, '/main/') ? 'POST' : 'GET', $url);
            self::assertResponseRedirects('http://localhost/prihlaseni', 302, $url);
        }
    }

    #[DataProvider('adminOnlyRequests')]
    public function testScorerIsForbidden(string $method, string $url): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);

        $this->client->request($method, $url);

        self::assertResponseStatusCodeSame(403);
    }

    public function testScorerLandsOnResultsAndSeesOnlyTheScorerTabs(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);
        $this->demo()->fillPlayers(Game::Nhl);

        $this->client->request('GET', '/admin?hra=nhl');
        self::assertResponseRedirects('/admin/vysledky?hra=nhl');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('body.theme-nhl');
        self::assertSame(['Výsledky', 'Pavouk'], $crawler->filter('.a-tab')->each(static fn ($tab): string => $tab->text()));
        self::assertSelectorTextSame('.a-stat dd', '24/24');
        self::assertStringNotContainsString('demo.nhl', (string) $this->client->getResponse()->getContent(), 'No personal data for a scorer.');

        $this->get('/admin/pavouk?hra=nhl');
    }

    public function testAdminSeesEveryTab(): void
    {
        $this->signIn();

        $crawler = $this->get('/admin');

        self::assertSame(['Hráči (0)', 'Losování', 'Výsledky', 'Pavouk', 'Partneři', 'Nastavení', 'Testování'], $crawler->filter('.a-tab')->each(static fn ($tab): string => $tab->text()));
        self::assertSelectorTextSame('.a-tab[aria-current="page"]', 'Hráči (0)');
    }

    public function testLoginPageIsStyledAndRedirectsASignedInUser(): void
    {
        $this->get('/prihlaseni');
        self::assertSelectorTextSame('h1', 'Přihlášení do administrace');
        self::assertSelectorExists('link[href*="admin"][rel="stylesheet"]');
        self::assertSelectorExists('button.a-btn[type="submit"]');

        $this->signIn();
        $this->client->request('GET', '/prihlaseni');
        self::assertResponseRedirects('/admin');
    }
}
