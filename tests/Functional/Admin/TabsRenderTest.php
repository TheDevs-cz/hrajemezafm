<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\AddPartner\AddPartnerCommand;
use App\Entity\PartnerType;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every tab renders for both competitions in the empty, drawn and closed state (strict Twig variables in tests).
 */
final class TabsRenderTest extends AdminWebTestCase
{
    private const array TABS = [
        '/admin' => 'Přihlášení hráči',
        '/admin/losovani' => 'Rozlosování skupin',
        '/admin/losovani/zrusit' => 'Rozlosování skupin',
        '/admin/vysledky' => 'Výsledky skupin',
        '/admin/vysledky?zapsat=1' => 'Výsledky skupin',
        '/admin/vysledky?skupina=B' => 'Výsledky skupin',
        '/admin/vysledky?skupina=C&zapas=7' => 'Výsledky skupin',
        '/admin/pavouk' => 'Pavouk',
        '/admin/pavouk?pavouk=porazeni&zapas=q2' => 'Pavouk',
        '/admin/pavouk?zapas=f' => 'Pavouk',
        '/admin/partneri' => 'Partneři turnaje',
        '/admin/nastaveni' => 'Nastavení',
        '/admin/testovani' => 'Testování',
        '/admin/testovani/obnovit' => 'Testování',
    ];

    /**
     * @return iterable<string, array{Game, string}>
     */
    public static function states(): iterable
    {
        foreach (Game::cases() as $game) {
            foreach (['empty', 'registered', 'drawn', 'closed'] as $state) {
                yield $game->value.' '.$state => [$game, $state];
            }
        }
    }

    #[DataProvider('states')]
    public function testEveryTabRenders(Game $game, string $state): void
    {
        $this->signIn();
        match ($state) {
            'registered' => $this->demo()->fillPlayers($game),
            'drawn' => $this->drawn($game),
            'closed' => $this->closed($game),
            default => null,
        };
        if ('empty' !== $state) {
            $this->dispatch(new AddPartnerCommand('Pivovar Radegast', 'radegast.cz', PartnerType::Title, null));
        }

        foreach (self::TABS as $url => $heading) {
            $url .= (str_contains($url, '?') ? '&' : '?').'hra='.$game->value;
            $this->get($url);
            self::assertSelectorExists('body.theme-'.$game->value, $url);
            self::assertSelectorTextSame('h1', $heading, $url);
            self::assertSelectorTextSame('.a-toggle__item[aria-current]', $game->shortLabel(), $url);
        }

        $players = $this->get('/admin?hra='.$game->value);
        if ('empty' === $state) {
            self::assertSelectorTextSame('.a-empty', 'Zatím se nikdo nepřihlásil.');
            self::assertSelectorTextSame('.a-stat--played dd', '—');
        } else {
            self::assertCount(24, $players->filter('.a-player'));
            self::assertSelectorTextSame('.a-tab[aria-current]', 'Hráči (24)');
        }
    }

    public function testStatsAndPlayerRowsShowTheBriefColumns(): void
    {
        $this->signIn();
        $this->demo()->fillPlayers(Game::Fifa);

        $crawler = $this->get('/admin');

        self::assertSame(['24/24', '16', '8', '—'], $crawler->filter('.a-stat dd')->each(static fn ($node): string => $node->text()));
        self::assertSame(['Přihlášeno', 'Zaplaceno', 'Rezervace', 'Odehráno ve skupinách'], $crawler->filter('.a-stat dt')->each(static fn ($node): string => $node->text()));
        $first = $crawler->filter('.a-player')->first();
        self::assertSame('#1', $first->filter('.a-player__n')->text());
        self::assertSame('Demo Hráč 1', $first->filter('.a-player__name')->text());
        self::assertSame('14 let · souhlas rodiče', $first->filter('.a-player__contact .a-warn')->text(), 'A minor in yellow with the parental consent.');
        self::assertSame('Rezervace', $first->filter('.a-status__label')->text());
        self::assertSame('Zaplaceno ✓', $first->filter('.a-player__actions button')->text());
        self::assertSame('Zaplaceno', $crawler->filter('.a-player')->eq(1)->filter('.a-status__label')->text());
        self::assertSame('Zrušit platbu', $crawler->filter('.a-player')->eq(1)->filter('.a-player__actions button')->text());
    }
}
