<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\AddPartner\AddPartnerCommand;
use App\Command\SetPaymentDetails\SetPaymentDetailsCommand;
use App\Entity\PartnerType;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Game;

/**
 * Every admin POST refuses a forged token: it redirects with the flash and changes nothing.
 */
final class CsrfTest extends AdminWebTestCase
{
    public function testForgedTokenIsRefusedEverywhere(): void
    {
        $this->signIn();
        $this->closed();
        $partnerId = $this->dispatch(new AddPartnerCommand('Pivovar Radegast', null, PartnerType::Partner, null));
        $this->dispatch(new SetPaymentDetailsCommand('19-2000145399/0800', null));
        $playerId = $this->dashboard()->players(Game::Fifa)[0]->id;
        $before = $this->snapshot();

        $requests = [
            '/admin/hraci/'.$playerId.'/platba' => ['zaplaceno' => '1'],
            '/admin/hraci/'.$playerId.'/upravit' => ['prezdivka' => 'Hacker', 'tym' => '__custom', 'vlastni_tym' => 'X', 'jmeno' => 'A', 'prijmeni' => 'B', 'email' => 'x@example.test'],
            '/admin/hraci/'.$playerId.'/smazat' => [],
            '/admin/losovani' => [],
            '/admin/losovani/zrusit' => [],
            '/admin/vysledky/A/1' => ['domaci' => '9', 'hoste' => '9'],
            '/admin/vysledky/A/2' => ['smazat' => '1'],
            '/admin/vysledky/uzavrit' => [],
            '/admin/vysledky/otevrit' => [],
            '/admin/pavouk/main/q1' => ['domaci' => '3', 'hoste' => '0'],
            '/admin/pavouk/main/q2' => ['smazat' => '1'],
            '/admin/partneri' => ['nazev' => 'Hacker'],
            '/admin/partneri/'.$partnerId.'/smazat' => [],
            '/admin/nastaveni/registrace' => ['otevrit' => '0'],
            '/admin/nastaveni/anonymizace' => ['potvrzeni' => $this->dashboard()->edition()->name],
            '/admin/nastaveni/platebni-udaje' => ['ucet' => '123456789/0800', 'poznamka' => 'Hacker'],
            '/admin/nastaveni/platebni-udaje/odeslat' => [],
            '/admin/testovani' => ['akce' => 'hraci'],
            '/admin/testovani/obnovit' => [],
        ];

        foreach ($requests as $url => $data) {
            $this->client->request('POST', $url.'?hra=fifa', [...$data, '_token' => 'forged']);
            self::assertResponseRedirects(null, 302, $url);
            $this->client->followRedirect();
            $this->assertFlash('Formulář vypršel, zkus to prosím znovu.', 'error');
        }

        self::assertSame($before, $this->snapshot());
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(): array
    {
        $dashboard = $this->dashboard();
        $brackets = $dashboard->brackets(Game::Fifa);

        return [
            'players' => $this->playerCount(),
            'paid' => $dashboard->stats(Game::Fifa)->paid,
            'played' => $dashboard->stats(Game::Fifa)->played,
            'groups closed' => $brackets->groupsClosed,
            'q1 played' => $brackets->main->match(BracketKey::Q1)->played,
            'nicknames' => array_map(static fn ($row): string => $row->nickname, $dashboard->players(Game::Fifa)),
            'anonymised' => array_filter(array_map(static fn ($row): bool => $row->anonymized, $dashboard->players(Game::Fifa))),
            'partners' => \count($dashboard->partners()),
            'registration open' => $dashboard->edition()->registrationOpen,
            'payment' => [$dashboard->payment()->account, $dashboard->payment()->note, $dashboard->payment()->pendingCount],
            'payment instructions sent' => (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM player WHERE payment_instructions_sent_at IS NOT NULL'),
            'results' => (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM match_result'),
        ];
    }
}
