<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Controller\Public\RegistrationFormTimer;
use App\Query\PublicTournamentQuery;
use App\Tournament\Game;
use App\Tournament\GroupSchedule;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The club's acceptance run (spec „Podklady, otevřené otázky a převzetí“), only through HTTP: 24 registrations on the
 * public form, payments, draw, 60 group results through the wizard, closing the groups, both brackets to the winner.
 */
final class TournamentAcceptanceTest extends AdminWebTestCase
{
    public function testWholeTournamentThroughTheBrowser(): void
    {
        $this->registerOnThePublicForm(Game::Fifa, 24);
        self::assertSame(24, $this->playerCount());

        $this->signIn();

        // Payments.
        $crawler = $this->get('/admin');
        self::assertCount(24, $crawler->filter('.a-player'));
        self::assertSame('0', $crawler->filter('.a-stat--paid dd')->text());
        foreach ($crawler->filter('.a-player')->each(static fn (Crawler $row): string => (string) $row->attr('id')) as $rowId) {
            $crawler = $this->press($crawler, 'Zaplaceno ✓', scope: '#'.$rowId);
        }
        self::assertSame(['24/24', '24', '0', '—'], $crawler->filter('.a-stat dd')->each(static fn (Crawler $node): string => $node->text()));

        // Draw.
        $crawler = $this->get('/admin/losovani');
        self::assertSelectorTextSame('.a-draw-note.a-ok', 'Všech 24 hráčů je přihlášeno a zaplaceno.');
        $crawler = $this->press($crawler, 'Automaticky rozlosovat');
        $this->assertFlash('Hotovo, skupiny jsou rozlosované. Na webu se už ukazují.');
        self::assertCount(24, $crawler->filter('.a-draw-row__nick'));

        // 60 group results: open the wizard once per group, then let it move to the next match after each save.
        foreach (['A', 'B', 'C', 'D'] as $g => $group) {
            $crawler = $this->get('/admin/vysledky?skupina='.$group.'&zapas=1');
            for ($number = 1; $number <= GroupSchedule::MATCH_COUNT; ++$number) {
                self::assertSelectorTextSame('.a-wizard__step--score .a-label', '3. Výsledek · Zápas '.$number);
                $crawler = $this->press($crawler, 'Uložit výsledek', ['domaci' => (string) (($number + $g) % 4), 'hoste' => (string) (($number * 2) % 3)]);
                self::assertSelectorExists('.a-flash--ok');
            }
            self::assertSelectorNotExists('.a-wizard__step--score');
        }
        self::assertSelectorTextSame('.a-progress__text', 'Odehráno 60 z 60 zápasů');
        self::assertSelectorTextSame('.a-stat--played dd', '60/60');

        // Close the groups.
        $this->press($this->get('/admin/vysledky'), 'Odehrány základní skupiny → nasadit do pavouků');
        $this->assertFlash('Skupiny uzavřené. První dva jsou v hlavním pavouku, třetí a čtvrtý v pavouku poražených.');

        // Both brackets, round by round (a save clears the later rounds). Main QF 1 is a draw won on penalties.
        foreach (['main' => '', 'losers' => '&pavouk=porazeni'] as $type => $parameter) {
            foreach (['q1', 'q2', 'q3', 'q4', 's1', 's2', 'f', 't'] as $i => $key) {
                $crawler = $this->get('/admin/pavouk?zapas='.$key.$parameter);
                $values = 'main' === $type && 'q1' === $key
                    ? ['domaci' => '1', 'hoste' => '1', 'vitez' => 'away']
                    : ['domaci' => (string) (3 + $i % 2), 'hoste' => (string) ($i % 3)];
                $this->press($crawler, 'Uložit výsledek', $values);
                $this->assertFlash('Výsledek uložen, vítěz postoupil dál.');
            }
        }

        $crawler = $this->get('/admin/pavouk');
        self::assertSame('1 (P)', $crawler->filter('#zapas-q1 .is-winner .a-bcard__score')->text());
        $champion = $crawler->filter('#zapas-f .is-winner .a-bcard__name')->text();
        $runnerUp = $crawler->filter('#zapas-f .a-bcard__line:not(.is-winner) .a-bcard__name')->text();
        self::assertSelectorTextSame('.a-champion', '🏆 Vítěz turnaje: '.$champion);
        self::assertSame($champion, $this->dashboard()->brackets(Game::Fifa)->main->champion?->nickname);

        $crawler = $this->get('/admin/pavouk?pavouk=porazeni');
        $losersChampion = $crawler->filter('#zapas-f .is-winner .a-bcard__name')->text();
        self::assertSelectorTextSame('.a-champion', '🏆 Vítěz pavouka poražených: '.$losersChampion);

        // The public bracket shows the final with both finalists and the champion's winning score.
        $public = $this->get('/?hra=fifa');
        $final = $public->filter('.bk[data-bracket-type="main"] .bk__finals .match')->first();
        self::assertSame([$champion, $runnerUp], $final->filter('.match__name')->each(static fn (Crawler $node): string => $node->text()));
        self::assertSame(['3', '0'], $final->filter('.match__score')->each(static fn (Crawler $node): string => $node->text()));
        self::assertSame('1 P', $public->filter('.bk[data-bracket-type="main"] .match')->first()->filter('.match__score')->eq(1)->text());
        self::assertSame($losersChampion, $public->filter('.bk[data-bracket-type="losers"] .bk__finals .match')->first()->filter('.match__name')->first()->text());
    }

    private function registerOnThePublicForm(Game $game, int $count): void
    {
        // The limiter keeps its state in a filesystem cache that outlives tests and runs.
        self::getContainer()->get('cache.rate_limiter')->clear();
        $teams = $this->service(PublicTournamentQuery::class)->freeTeams($game);
        $startedAt = $this->service(RegistrationFormTimer::class)->issue(new \DateTimeImmutable('-30 seconds'));

        for ($n = 1; $n <= $count; ++$n) {
            $this->client->request('POST', '/prihlaska', ['registration' => [
                'game' => $game->value,
                'firstName' => 'Hráč',
                'lastName' => 'Číslo '.$n,
                'email' => sprintf('akceptace%d@example.test', $n),
                'phone' => '777 000 '.(100 + $n),
                'age' => (string) (15 + $n),
                'parentalConsent' => 15 + $n < 18 ? '1' : '',
                'nickname' => 'Akceptace_'.$n,
                'team' => $teams[$n - 1]->code,
                'customTeamName' => '',
                'gdprConsent' => '1',
                'website' => '',
                'started_at' => $startedAt,
                '_token' => 'csrf-token',
            ]], [], [
                'HTTP_SEC_FETCH_SITE' => 'same-origin',
                // Players at the venue share one IP; the limiter allows 8 per 10 minutes, so each registration comes from its own.
                'REMOTE_ADDR' => '10.0.0.'.$n,
            ]);
            self::assertResponseStatusCodeSame(303, 'Registration '.$n);
        }
    }
}
