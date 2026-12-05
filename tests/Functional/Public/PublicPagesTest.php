<?php

declare(strict_types=1);

namespace App\Tests\Functional\Public;

use App\Command\AddPartner\AddPartnerCommand;
use App\Command\MarkPlayerPaid\MarkPlayerPaidCommand;
use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Entity\PartnerType;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

final class PublicPagesTest extends PublicWebTestCase
{
    /**
     * @return list<string>
     */
    private static function pageUrls(string $game): array
    {
        return [
            '/?hra='.$game,
            '/skupina/a?hra='.$game,
            '/skupina/b?hra='.$game,
            '/skupina/c?hra='.$game,
            '/skupina/d?hra='.$game,
            '/pravidla?hra='.$game,
            '/o-co-se-hraje?hra='.$game,
            '/ochrana-osobnich-udaju?hra='.$game,
            '/souhlas-zakonneho-zastupce?hra='.$game,
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function statesAndGames(): iterable
    {
        foreach (['empty', 'drawn', 'closed'] as $state) {
            foreach (['fifa', 'nhl'] as $game) {
                yield "$state $game" => [$state, $game];
            }
        }
    }

    #[DataProvider('statesAndGames')]
    public function testEveryPageRendersInEveryState(string $state, string $game): void
    {
        match ($state) {
            'drawn' => $this->drawnWithResults(Game::from($game)),
            'closed' => $this->closedWithBracketResults(Game::from($game)),
            default => null,
        };

        foreach (self::pageUrls($game) as $url) {
            $crawler = $this->client->request('GET', $url);

            self::assertResponseIsSuccessful($url);
            self::assertSelectorExists('html[lang="cs"]');
            self::assertSelectorExists('body.theme-'.$game);
            self::assertSelectorExists('main#obsah');
            self::assertNotSame('', trim($crawler->filter('title')->text()), $url);
            self::assertCount(1, $crawler->filter('meta[name="description"]'), $url);
            $this->assertNoCookies($url);
        }
    }

    public function testEmptyCompetition(): void
    {
        $crawler = $this->client->request('GET', '/?hra=nhl');

        self::assertSelectorTextSame('.band__sub', 'Zbývá 32 týmů');
        self::assertCount(32, $crawler->filter('.team-item--free'));
        self::assertCount(24, $crawler->filter('#skupiny tbody tr.is-empty'));
        self::assertSame('Volné místo', $crawler->filter('#skupiny tbody tr')->first()->filter('.group-table__names')->text());
        self::assertSame(['1. místo (A)', '2. místo (B)'], $this->bracketNames($crawler, 'main', 'q1'));
        self::assertSame(['3. místo (A)', '4. místo (B)'], $this->bracketNames($crawler, 'losers', 'q1'));
        self::assertSame(['Vítěz SF 1', 'Vítěz SF 2'], $this->bracketNames($crawler, 'main', 'f'));
        self::assertSame(['Poražený SF 1', 'Poražený SF 2'], $this->bracketNames($crawler, 'main', 't'));
        self::assertSelectorTextSame('.bk[data-bracket-type="losers"] .bk__final-label', 'Finále poražených');

        $crawler = $this->client->request('GET', '/skupina/c?hra=nhl');
        self::assertSelectorTextContains('.subpage__note--schedule', 'Stanice NHL 3 · 15 zápasů po 20 minutách · každý s každým · jména doplníme po losování');
        self::assertCount(5, $crawler->filter('.round'));
        self::assertCount(15, $crawler->filter('.mg'));
        self::assertSame(['Zápas 1', 'Hráč C1', 'Hráč C6'], [$crawler->filter('.mg__no')->first()->text(), $crawler->filter('.mg__home')->first()->text(), $crawler->filter('.mg__away')->first()->text()]);
        self::assertCount(15, $crawler->filter('.mg__score--empty'));
    }

    public function testBeforeTheDrawSeedsTakePositionOneAndTeamsShowTheirState(): void
    {
        $reserved = $this->register(Game::Fifa, 'ARS', ['nickname' => 'Lipina_07']);
        $paid = $this->register(Game::Fifa, 'INT', ['nickname' => 'Valcir99']);
        $this->dispatch(new MarkPlayerPaidCommand($paid));
        $this->seed(Game::Fifa, $reserved);

        $crawler = $this->client->request('GET', '/');

        self::assertSelectorTextSame('.band__sub', 'Zbývá 22 klubů');
        self::assertSame('Arsenal', $crawler->filter('.team-item--reserved .team-item__main')->text());
        self::assertSelectorTextContains('.team-item--reserved .team-item__reserved', 'rezervace');
        self::assertSame('Inter Milán', $crawler->filter('.team-item--paid .team-item__main')->text());
        $options = $crawler->filter('select[name="registration[team]"] option')->each(static fn (Crawler $option): string => (string) $option->attr('value'));
        self::assertNotContains('ARS', $options);
        self::assertNotContains('INT', $options);
        self::assertContains('PSG', $options);
        self::assertSame('__jiny', end($options));

        // Group A: the seed at position 1, five empty slots. The other groups are empty.
        $groupA = $crawler->filter('#skupiny .groups__item')->first();
        self::assertSame('Lipina_07', $groupA->filter('.group-table__nick')->text());
        self::assertSame('Arsenal', $groupA->filter('.group-table__club')->text());
        self::assertCount(5, $groupA->filter('tr.is-empty'));
        self::assertCount(23, $crawler->filter('#skupiny tr.is-empty'));

        $crawler = $this->client->request('GET', '/skupina/a');
        self::assertSame(['Lipina_07', 'Hráč A6'], [$crawler->filter('.mg__home')->first()->text(), $crawler->filter('.mg__away')->first()->text()]);
    }

    public function testDrawnGroupsShowNamesAndResults(): void
    {
        $this->drawnWithResults(Game::Fifa, 3);

        $crawler = $this->client->request('GET', '/skupina/a');

        self::assertSelectorTextContains('.subpage__note--schedule', 'Stanice FIFA 1 · 15 zápasů po 15 minutách · každý s každým · výsledky se doplňují průběžně');
        self::assertCount(0, $crawler->filter('tr.is-empty'));
        self::assertSame(['2 : 1', '2 : 1', '2 : 1'], \array_slice($crawler->filter('.mg__score')->each(static fn (Crawler $score): string => trim($score->text())), 0, 3));
        self::assertCount(12, $crawler->filter('.mg__score--empty'));
        self::assertStringNotContainsString('Hráč A', $crawler->filter('.rounds')->text());
        self::assertSame('3', $crawler->filter('.group-table__points')->first()->text());

        $crawler = $this->client->request('GET', '/');
        self::assertCount(0, $crawler->filter('#skupiny tr.is-empty'));
        // Brackets keep their placeholders until the groups are closed.
        self::assertSame(['1. místo (A)', '2. místo (B)'], $this->bracketNames($crawler, 'main', 'q1'));
    }

    public function testClosedGroupsShowBracketNamesAndTieBreakMarker(): void
    {
        $this->closedWithBracketResults(Game::Nhl);

        $crawler = $this->client->request('GET', '/?hra=nhl');

        $names = $this->bracketNames($crawler, 'main', 'q1');
        self::assertNotContains('1. místo (A)', $names);
        $scores = $crawler->filter('.bk[data-bracket-type="main"] .match')->first()->filter('.match__score')->each(static fn (Crawler $score): string => trim($score->text()));
        self::assertSame(['2', '2 P'], $scores);
        self::assertStringNotContainsString('Vítěz', $crawler->filter('#pavouk')->text());
        self::assertStringNotContainsString('–', $crawler->filter('.bk[data-bracket-type="losers"]')->text());
    }

    public function testPartnersShowPlaceholdersUntilThereAreSome(): void
    {
        $crawler = $this->client->request('GET', '/');
        self::assertSelectorTextSame('.partners__placeholder--title', '[LOGO TITULÁRNÍHO PARTNERA]');
        self::assertCount(7, $crawler->filter('.partners__placeholder'));

        $logo = sys_get_temp_dir().'/partner-'.bin2hex(random_bytes(4)).'.png';
        $image = imagecreatetruecolor(40, 20);
        imagepng($image, $logo);
        $this->dispatch(new AddPartnerCommand('Pivovar Radegast', 'radegast.cz', PartnerType::Title, new \SplFileInfo($logo)));
        $this->dispatch(new AddPartnerCommand('Herní klub Beskydy', null, PartnerType::Partner, null));
        @unlink($logo);

        $crawler = $this->client->request('GET', '/');

        self::assertSelectorNotExists('.partners__placeholder');
        $title = $crawler->filter('.partners__title-link');
        self::assertSame('https://radegast.cz', $title->attr('href'));
        self::assertSame('Pivovar Radegast', $title->text());
        self::assertMatchesRegularExpression('~^/uploads/partners/[^/]+\.png$~', (string) $title->filter('img')->attr('src'));
        self::assertSame('240', $title->filter('img')->attr('width'));
        self::assertSame('#', $crawler->filter('.partners__item')->attr('href'));
        self::assertSelectorTextSame('.partners__item', 'Herní klub Beskydy');
    }

    public function testClosedRegistrationShowsNotice(): void
    {
        $this->dispatch(new SetRegistrationOpenCommand(false));

        $this->client->request('GET', '/');

        self::assertSelectorNotExists('form.reg-form');
        self::assertSelectorTextContains('.form-closed', 'Přihlášky jsou teď uzavřené');
    }

    public function testFullCompetitionIsAnnouncedBeforeSubmit(): void
    {
        $this->demo()->fillPlayers(Game::Nhl);

        $crawler = $this->client->request('GET', '/?hra=nhl');
        self::assertSelectorTextSame('.form-full .form-closed__title', 'Tahle soutěž je už plná.');
        self::assertNull($crawler->filter('.form-full')->attr('hidden'));
        self::assertNotNull($crawler->filter('.reg-form .submit')->attr('disabled'));
        self::assertSame('{"nhl":true,"fifa":false}', $crawler->filter('.reg-form')->attr('data-registration-full-value'));

        $crawler = $this->client->request('GET', '/?hra=fifa');
        self::assertNotNull($crawler->filter('.form-full')->attr('hidden'));
        self::assertNull($crawler->filter('.reg-form .submit')->attr('disabled'));
    }

    public function testRegistrationFormFields(): void
    {
        $crawler = $this->client->request('GET', '/?hra=nhl');

        $form = $crawler->filter('form.reg-form');
        self::assertCount(1, $form);
        self::assertSame('/prihlaska#prihlaska', $form->attr('action'));
        foreach (['game', 'firstName', 'lastName', 'email', 'phone', 'age', 'nickname', 'team', 'customTeamName', 'parentalConsent', 'gdprConsent', 'website', 'started_at', '_token'] as $field) {
            self::assertCount(1, $form->filter(\sprintf('[name="registration[%s]"]', $field)), $field);
        }
        self::assertSame('nhl', $form->filter('select[name="registration[game]"] option[selected]')->attr('value'));
        self::assertCount(32 + 2, $form->filter('select[name="registration[team]"] option'));
        self::assertSelectorTextContains('#prihlaska .section__lead', 'startovné 350 Kč');
        self::assertSelectorTextContains('#hry .section__lead', 'sobota 16. 1. 2027');
    }

    public function testHeaderLinksToTheAdministration(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorExists('.nav__admin[href="/admin"]');
    }

    public function testUnknownGameFallsBackToFifa(): void
    {
        $this->client->request('GET', '/?hra=xbox');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('body.theme-fifa');
    }

    public function testUnknownGroupIsNotFound(): void
    {
        $this->client->request('GET', '/skupina/e');

        self::assertResponseStatusCodeSame(404);
    }

    public function testRegistrationUrlLeadsBackToTheForm(): void
    {
        $this->client->request('GET', '/prihlaska?hra=nhl');

        self::assertResponseRedirects('/?hra=nhl#prihlaska');
    }

    public function testPersonalDataNeverAppearsOnPublicPages(): void
    {
        $this->register(Game::Fifa, 'ARS', ['firstName' => 'Bohumil', 'lastName' => 'Křenovský', 'email' => 'bohumil.krenovsky@example.test', 'phone' => '601 987 654', 'age' => 37, 'nickname' => 'Lipina_07']);
        $this->demo()->fillPlayers(Game::Fifa);
        $this->demo()->fillPlayers(Game::Nhl);
        $this->closedWithBracketResults(Game::Fifa);

        $urls = [...self::pageUrls('fifa'), ...self::pageUrls('nhl'), '/_fragment/tymy', '/_fragment/skupiny', '/_fragment/pavouk', '/_fragment/skupina/a', '/_fragment/tymy?hra=nhl'];
        $seen = false;
        foreach ($urls as $url) {
            $this->client->request('GET', $url);
            $html = (string) $this->client->getResponse()->getContent();
            $seen = $seen || str_contains($html, 'Lipina_07');
            foreach (['Bohumil', 'Křenovský', 'bohumil.krenovsky', '601 987 654', 'Demo Hráč', 'Hráč 1<', 'demo.fifa', 'demo.nhl', '@example.test', '700 000'] as $personal) {
                self::assertStringNotContainsString($personal, $html, sprintf('%s shows personal data „%s“.', $url, $personal));
            }
        }
        self::assertTrue($seen, 'The nickname is public and must be shown somewhere.');
    }

    /**
     * @return list<string>
     */
    private function bracketNames(Crawler $crawler, string $type, string $key): array
    {
        $index = array_search($key, ['q1', 'q2', 'q3', 'q4', 's1', 's2', 'f', 't'], true);

        return $crawler->filter(sprintf('.bk[data-bracket-type="%s"] .match', $type))->eq((int) $index)->filter('.match__name')->each(static fn (Crawler $name): string => $name->text());
    }
}
