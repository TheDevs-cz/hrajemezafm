<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\SetPaymentDetails\SetPaymentDetailsCommand;
use App\Tests\Support\TournamentBuilder;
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

    public function testSavePaymentDetails(): void
    {
        $this->signIn();
        $crawler = $this->get('/admin/nastaveni');
        self::assertSelectorTextContains('#platba .a-setting-state', 'Číslo účtu zatím chybí.');
        self::assertSelectorTextSame('#platba-odeslat .a-btn--off', 'Poslat platební údaje hráčům, kteří je ještě nedostali (0)');

        $crawler = $this->press($crawler, 'Uložit platební údaje', ['ucet' => '19-2000145399', 'poznamka' => 'Do zprávy napiš přezdívku.']);
        $this->assertFlash('Zkontroluj číslo účtu. Zadej ho ve tvaru 123456789/0800 (případně s předčíslím 19-123456789/0800), nebo jako IBAN začínající CZ.', 'error');
        self::assertSame('19-2000145399', $crawler->filter('input[name="ucet"]')->attr('value'), 'The typed values come back.');
        self::assertSame('Do zprávy napiš přezdívku.', $crawler->filter('input[name="poznamka"]')->attr('value'));
        self::assertNull($this->dashboard()->payment()->account);

        $crawler = $this->press($crawler, 'Uložit platební údaje', ['ucet' => '19-2000145399/0800', 'poznamka' => str_repeat('x', 201)]);
        $this->assertFlash('Poznámka k platbě může mít nejvýš 200 znaků.', 'error');

        $crawler = $this->press($crawler, 'Uložit platební údaje', ['ucet' => ' 19-2000145399/0800 ', 'poznamka' => 'Do zprávy napiš přezdívku.']);
        $this->assertFlash('Platební údaje jsou uložené.');
        self::assertSelectorTextContains('#platba .a-setting-state', 'Účet pro startovné: 19-2000145399/0800');
        self::assertSame('19-2000145399/0800', $crawler->filter('input[name="ucet"]')->attr('value'));
        $payment = $this->dashboard()->payment();
        self::assertSame('19-2000145399/0800', $payment->account);
        self::assertSame('Do zprávy napiš přezdívku.', $payment->note);
    }

    public function testSendPaymentDetailsAfterAConfirmation(): void
    {
        $this->signIn();
        foreach (['PSG' => 'prvni@example.test', 'RMA' => 'druhy@example.test'] as $team => $email) {
            $this->dispatch(TournamentBuilder::registration(Game::Fifa, ['teamCode' => $team, 'email' => $email]));
        }
        $this->dispatch(new SetPaymentDetailsCommand('19-2000145399/0800', null));

        $crawler = $this->get('/admin/nastaveni');
        $link = $crawler->selectLink('Poslat platební údaje hráčům, kteří je ještě nedostali (2)');
        self::assertCount(1, $link);

        $crawler = $this->client->click($link->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#platba-odeslat .a-confirm', 'Poslat e-mail 2 hráčům?');
        self::assertSame(0, $this->sentCount(), 'The confirmation page sends nothing.');

        $crawler = $this->press($crawler, 'Ano, poslat');
        $this->assertFlash('Platební údaje jsme poslali 2 hráčům.');
        self::assertSame(2, $this->sentCount());
        self::assertSelectorTextSame('#platba-odeslat .a-btn--off', 'Poslat platební údaje hráčům, kteří je ještě nedostali (0)');
        self::assertSelectorTextContains('#platba-odeslat', 'Všichni rezervovaní hráči už platební údaje dostali.');

        // A stale confirmation page (second tab, double click) sends nothing more.
        $this->client->request('POST', '/admin/nastaveni/platebni-udaje/odeslat?hra=fifa', ['_token' => $this->csrfToken($crawler)]);
        $this->client->followRedirect();
        $this->assertFlash('Platební údaje už mají všichni rezervovaní hráči. Nikomu nic neodešlo.');
        self::assertSame(2, $this->sentCount());
    }

    public function testSendingWithoutAnAccountIsRefused(): void
    {
        $this->signIn();
        $this->dispatch(TournamentBuilder::registration(Game::Fifa, ['teamCode' => 'PSG']));

        $crawler = $this->get('/admin/nastaveni/platebni-udaje/odeslat');
        self::assertSelectorNotExists('#platba-odeslat .a-confirm');
        self::assertSelectorTextSame('#platba-odeslat .a-btn--off', 'Poslat platební údaje hráčům, kteří je ještě nedostali (1)');

        $this->client->request('POST', '/admin/nastaveni/platebni-udaje/odeslat?hra=fifa', ['_token' => $this->csrfToken($crawler)]);
        $this->client->followRedirect();
        $this->assertFlash('Nejdřív ulož číslo účtu, bez něj hráčům nemáme co poslat.', 'error');
        self::assertSame(0, $this->sentCount());
    }

    private function sentCount(): int
    {
        return (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM player WHERE payment_instructions_sent_at IS NOT NULL');
    }
}
