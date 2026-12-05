<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\RecordBracketResult\RecordBracketResultCommand;
use App\Entity\AdminUser;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\TieWinner;

final class BracketTest extends AdminWebTestCase
{
    public function testBeforeClosingTheGroups(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);
        $this->drawn();

        $this->get('/admin/pavouk?zapas=q1');

        self::assertSelectorTextSame('.a-empty', 'Pavouk se naplní automaticky, až v záložce Výsledky potvrdíš „Odehrány základní skupiny“.');
        self::assertSelectorNotExists('.a-bcard');
        self::assertSelectorNotExists('form.a-score-form');
    }

    public function testColumnsAndCards(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);
        $this->closed(Game::Nhl);

        $crawler = $this->get('/admin/pavouk?hra=nhl');

        self::assertSame(['Čtvrtfinále', 'Semifinále', 'Finále'], $crawler->filter('.a-bracket__title')->each(static fn ($node): string => $node->text()));
        self::assertSame(['Čtvrtfinále 1', 'Čtvrtfinále 2', 'Čtvrtfinále 3', 'Čtvrtfinále 4', 'Semifinále 1', 'Semifinále 2', 'Finále', 'O 3. místo'], $crawler->filter('.a-bcard__label')->each(static fn ($node): string => $node->text()));
        self::assertCount(4, $crawler->filter('.a-bcard__btn'), 'Only the quarter-finals have both players.');
        self::assertSame('Vítěz ČF 1', $crawler->filter('#zapas-s1 .a-bcard__name')->first()->text());

        $losers = $this->get('/admin/pavouk?hra=nhl&pavouk=porazeni');
        self::assertSelectorTextSame('.a-toggle--bracket [aria-current]', 'Pavouk poražených');
        self::assertSame('Finále poražených', $losers->filter('#zapas-f .a-bcard__label')->text());
    }

    public function testDrawNeedsTheTieWinner(): void
    {
        $this->signIn(AdminUser::ROLE_SCORER);
        $this->closed();

        $crawler = $this->get('/admin/pavouk?zapas=q1');
        self::assertSelectorTextSame('#zapis-title', 'Zapsat výsledek · Čtvrtfinále 1');
        self::assertSelectorTextSame('.a-tie legend', 'Remíza, kdo vyhrál prodloužení / penalty?');
        $home = $crawler->filter('.a-score__name--home')->text();

        $crawler = $this->press($crawler, 'Uložit výsledek', ['domaci' => '2', 'hoste' => '2']);
        self::assertSelectorTextSame('#zapis .a-flash--error > span', 'Při remíze vyber, kdo vyhrál prodloužení nebo penalty.');
        self::assertSame('2', $crawler->filter('input[name="hoste"]')->attr('value'));

        $crawler = $this->press($crawler, 'Uložit výsledek', ['domaci' => '2', 'hoste' => '2', 'vitez' => 'home']);
        self::assertSelectorTextSame('.a-flash--ok > span', 'Výsledek uložen, vítěz postoupil dál.');
        self::assertSame($home, $crawler->filter('#zapas-q1 .is-winner .a-bcard__name')->text());
        self::assertSame('2 (P)', $crawler->filter('#zapas-q1 .is-winner .a-bcard__score')->text());
        self::assertSame($home, $crawler->filter('#zapas-s1 .a-bcard__name')->first()->text(), 'The winner moved on.');
        self::assertSame('Upravit výsledek', $crawler->filter('#zapas-q1 .a-bcard__btn')->text());

        $crawler = $this->press($this->get('/admin/pavouk?zapas=q1'), 'Uložit výsledek', ['domaci' => '', 'hoste' => '1']);
        self::assertSelectorTextSame('#zapis .a-flash--error > span', 'Zadej skóre obou hráčů.');
    }

    public function testDeleteClearsTheFollowingMatchesAndShowsTheChampion(): void
    {
        $this->signIn();
        $this->closed();
        foreach ([BracketKey::Q1, BracketKey::Q2, BracketKey::Q3, BracketKey::Q4, BracketKey::S1, BracketKey::S2, BracketKey::F] as $key) {
            $this->dispatch(new RecordBracketResultCommand(Game::Fifa, BracketType::Losers, $key, 1, 0, null));
        }

        $crawler = $this->get('/admin/pavouk?pavouk=porazeni');
        $champion = $crawler->filter('#zapas-f .is-winner .a-bcard__name')->text();
        self::assertSelectorTextSame('.a-champion', '🏆 Vítěz pavouka poražených: '.$champion);

        $this->press($this->get('/admin/pavouk?pavouk=porazeni&zapas=q2'), 'Smazat výsledek');

        self::assertSelectorTextSame('.a-flash--ok > span', 'Výsledek smazán.');
        self::assertSelectorNotExists('.a-champion');
        $board = $this->dashboard()->brackets(Game::Fifa)->losers;
        self::assertFalse($board->match(BracketKey::Q2)->played);
        self::assertFalse($board->match(BracketKey::S1)->played);
        self::assertFalse($board->match(BracketKey::F)->played);
        self::assertTrue($board->match(BracketKey::S2)->played);
    }

    public function testMatchWithoutPlayersHasNoPanel(): void
    {
        $this->signIn();
        $this->closed();
        $this->dispatch(new RecordBracketResultCommand(Game::Fifa, BracketType::Main, BracketKey::Q1, 3, 1, TieWinner::Home));

        $this->get('/admin/pavouk?zapas=s1');

        self::assertSelectorNotExists('#zapis');
    }
}
