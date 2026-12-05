<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Entity\AdminUser;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;

final class ResultsTest extends AdminWebTestCase
{
    public function testNotDrawn(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);

        $this->get('/admin/vysledky');

        self::assertSelectorTextSame('.a-empty', 'Nejdřív je potřeba rozlosovat skupiny (záložka Losování).');
    }

    public function testWizardSavesAndMovesToTheNextUnplayedMatch(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);
        $this->drawn();
        $this->dispatch(new RecordGroupResultCommand(Game::Fifa, GroupLetter::B, 4, 1, 1));

        $crawler = $this->get('/admin/vysledky');
        self::assertSelectorTextSame('.a-progress__text', 'Odehráno 1 z 60 zápasů');
        $crawler = $this->client->click($crawler->selectLink('+ Zapsat výsledek')->link());
        self::assertSelectorTextSame('#zapis-title', 'Zapsat výsledek · FIFA Cup');
        self::assertSame(['A', 'B', 'C', 'D'], $crawler->filter('.a-letter')->each(static fn ($node): string => $node->text()));

        $crawler = $this->client->click($crawler->filter('.a-letter')->eq(1)->link());
        self::assertCount(15, $crawler->filter('.a-match'));
        self::assertSame('1 : 1', $crawler->filter('.a-match')->eq(3)->filter('.a-match__score')->text());
        self::assertSame('nezapsáno', $crawler->filter('.a-match')->eq(2)->filter('.a-match__score')->text());

        $crawler = $this->client->click($crawler->filter('.a-match')->eq(2)->link());
        self::assertSelectorTextSame('.a-wizard__step--score .a-label', '3. Výsledek · Zápas 3');
        $home = $crawler->filter('.a-score__name--home')->text();
        $away = $crawler->filter('.a-score__name--away')->text();
        self::assertSelectorNotExists('button[name="smazat"]');

        $this->client->submit($crawler->selectButton('Uložit výsledek')->form(['domaci' => '3', 'hoste' => '0']));
        self::assertResponseRedirects('/admin/vysledky?hra=fifa&skupina=B&zapas=5#vysledek', 302, 'Match 4 is played, so the wizard skips to 5.');
        $crawler = $this->client->followRedirect();

        self::assertSelectorTextSame('.a-wizard__step--score .a-flash--ok > span', sprintf('Uloženo: %s 3:0 %s. Tabulka na webu je aktualizovaná.', $home, $away));
        self::assertSelectorTextSame('.a-wizard__step--score .a-label', '3. Výsledek · Zápas 5');
        self::assertSame('3 : 0', $crawler->filter('.a-match')->eq(2)->filter('.a-match__score')->text());
        self::assertSelectorTextSame('.a-stat--played dd', '2/60');
    }

    public function testLastMatchOfTheGroupClosesTheSelection(): void
    {
        $this->signIn();
        $this->drawn();

        $crawler = $this->get('/admin/vysledky?skupina=D&zapas=15');
        $this->client->submit($crawler->selectButton('Uložit výsledek')->form(['domaci' => '0', 'hoste' => '2']));

        self::assertResponseRedirects('/admin/vysledky?hra=fifa&skupina=D#zapis');
        $this->client->followRedirect();
        self::assertSelectorExists('#zapis .a-flash--ok');
    }

    public function testEmptyOrInvalidScoreIsRefused(): void
    {
        $this->signIn();
        $this->drawn();

        foreach ([['', '2'], ['2abc', '1'], ['-1', '1']] as [$home, $away]) {
            $crawler = $this->press($this->get('/admin/vysledky?skupina=A&zapas=1'), 'Uložit výsledek', ['domaci' => $home, 'hoste' => $away]);
            self::assertSelectorTextSame('.a-wizard__step--score .a-flash--error > span', 'Zadej skóre obou hráčů.');
            self::assertSame($home, $crawler->filter('input[name="domaci"]')->attr('value'), 'The typed score stays.');
        }
        self::assertSame(0, $this->dashboard()->stats(Game::Fifa)->played);
    }

    public function testDeleteResult(): void
    {
        $this->signIn();
        $this->drawn();
        $this->dispatch(new RecordGroupResultCommand(Game::Fifa, GroupLetter::C, 7, 2, 2));

        $crawler = $this->get('/admin/vysledky?skupina=C&zapas=7');
        self::assertSame('2', $crawler->filter('input[name="domaci"]')->attr('value'));
        $this->press($crawler, 'Smazat výsledek');

        self::assertSelectorTextSame('.a-flash--ok > span', 'Výsledek smazán.');
        self::assertSame(0, $this->dashboard()->stats(Game::Fifa)->played);
    }

    public function testScorerClosesGroupsButCannotReopenThem(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);
        $this->drawn();
        foreach (GroupLetter::cases() as $group) {
            for ($number = 1; $number <= GroupSchedule::MATCH_COUNT; ++$number) {
                if (GroupLetter::D !== $group || $number < 14) {
                    $this->dispatch(new RecordGroupResultCommand(Game::Fifa, $group, $number, 1, 0));
                }
            }
        }

        $crawler = $this->get('/admin/vysledky');
        self::assertSelectorTextSame('.a-close-groups .a-note', 'Zbývají zapsat 2 zápasy.');
        self::assertSelectorTextSame('.a-close-groups .a-btn--off', 'Odehrány základní skupiny → nasadit do pavouků');

        $token = $this->csrfToken($this->get('/admin/vysledky?skupina=A&zapas=1'));
        $this->client->request('POST', '/admin/vysledky/uzavrit?hra=fifa', ['_token' => $token]);
        $this->client->followRedirect();
        $this->assertFlash('Zbývají zapsat 2 zápasy.', 'error');

        $this->dispatch(new RecordGroupResultCommand(Game::Fifa, GroupLetter::D, 14, 0, 0));
        $this->dispatch(new RecordGroupResultCommand(Game::Fifa, GroupLetter::D, 15, 0, 3));
        $crawler = $this->get('/admin/vysledky');
        self::assertSelectorTextSame('.a-close-groups .a-note', 'Všechny zápasy jsou zapsané.');

        $crawler = $this->press($crawler, 'Odehrány základní skupiny → nasadit do pavouků');
        $this->assertFlash('Skupiny uzavřené. První dva jsou v hlavním pavouku, třetí a čtvrtý v pavouku poražených.');
        self::assertSelectorTextSame('.a-close-groups .a-ok', '✓ Skupiny jsou uzavřené, hráči jsou nasazení v pavoucích.');

        $refused = $this->press($this->get('/admin/vysledky?skupina=A&zapas=1'), 'Uložit výsledek', ['domaci' => '5', 'hoste' => '0']);
        self::assertSelectorTextSame('.a-wizard__step--score .a-flash--error > span', 'Skupiny jsou uzavřené. Pro opravu je nejdřív znovu otevři.');
        $this->press($refused, 'Smazat výsledek');
        self::assertSelectorTextSame('.a-flash--error > span', 'Skupiny jsou uzavřené.');

        // Reopening deletes the bracket results: a scorer does not get the button.
        $this->get('/admin/vysledky');
        self::assertSelectorNotExists('.a-close-groups form');
    }

    public function testAdminReopensGroups(): void
    {
        $this->signIn();
        $this->closed();

        $this->press($this->get('/admin/vysledky'), 'Znovu otevřít skupiny');

        $this->assertFlash('Skupiny jsou znovu otevřené, výsledky pavouků se smazaly.');
        self::assertSelectorExists('.a-close-groups form');
    }
}
