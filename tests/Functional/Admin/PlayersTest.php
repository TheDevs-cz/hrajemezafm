<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use Symfony\Component\DomCrawler\Field\FileFormField;
use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use App\Command\RegisterPlayer\RegisterPlayerCommand;
use App\Command\RegisterPlayer\RegistrationResult;
use App\Entity\PlayerStatus;
use App\Tournament\Game;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final class PlayersTest extends AdminWebTestCase
{
    public function testMarkPaidAndCancelPayment(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');

        $crawler = $this->press($this->get('/admin'), 'Zaplaceno ✓', scope: '#hrac-'.$id);
        $this->assertFlash('Lipina_07: označeno jako zaplaceno, tým je obsazený.');
        self::assertSame(PlayerStatus::Paid, $this->dashboard()->player(Game::Fifa, $id)->status);
        self::assertSame('Zaplaceno', $crawler->filter('#hrac-'.$id.' .a-status__label')->text());

        $this->press($crawler, 'Zrušit platbu', scope: '#hrac-'.$id);
        $this->assertFlash('Lipina_07: platba zrušena, tým je zpět v rezervaci.');
        self::assertSame(PlayerStatus::Reserved, $this->dashboard()->player(Game::Fifa, $id)->status);
    }

    public function testCsrfFailureChangesNothing(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');

        $this->client->request('POST', '/admin/hraci/'.$id.'/platba', ['zaplaceno' => '1', '_token' => 'forged']);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertFlash('Formulář vypršel, zkus to prosím znovu.', 'error');
        self::assertSame(PlayerStatus::Reserved, $this->dashboard()->player(Game::Fifa, $id)->status);
    }

    public function testEditPlayer(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');

        $crawler = $this->get('/admin/hraci/'.$id.'/upravit');
        self::assertSelectorTextSame('#upravit .a-panel__title', 'Upravit hráče');
        self::assertSame('ARS', $crawler->filter('select[name="tym"] option[selected]')->attr('value'));

        $this->press($crawler, 'Uložit změny', [
            'prezdivka' => ' Rys_FM ',
            'popisek' => 'A-tým Rysů',
            'tym' => 'BAR',
            'jmeno' => 'Martin',
            'prijmeni' => 'Horák',
            'email' => 'martin@example.test',
            'telefon' => '731 555 010',
            'vek' => '16',
            'souhlas_rodice' => true,
            'nasazeny' => true,
        ]);

        $this->assertFlash('Změny u hráče Rys_FM jsou uložené.');
        $row = $this->dashboard()->player(Game::Fifa, $id);
        self::assertSame(['Rys_FM', 'A-tým Rysů', 'BAR', 'Martin Horák', 'martin@example.test', 16, true, true], [$row->nickname, $row->note, $row->teamCode, $row->fullName, $row->email, $row->age, $row->parentalConsent, $row->seeded]);
        self::assertSelectorTextContains('#hrac-'.$id.' .a-player__nick', 'Rys_FM ★');
        self::assertSelectorTextSame('#hrac-'.$id.' .a-player__contact .a-warn', '16 let · souhlas rodiče');
    }

    public function testEditPlayerErrorKeepsTheInput(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');

        $crawler = $this->press($this->get('/admin/hraci/'.$id.'/upravit'), 'Uložit změny', ['prezdivka' => '  ', 'popisek' => 'Nový popisek']);

        $this->assertFlash('Přezdívka nesmí být prázdná.', 'error');
        self::assertSame('Nový popisek', $crawler->filter('input[name="popisek"]')->attr('value'));
        self::assertSame('Lipina_07', $this->dashboard()->player(Game::Fifa, $id)->nickname);
    }

    public function testCustomTeamWithLogo(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');
        $logo = sys_get_temp_dir().'/admin-logo-'.bin2hex(random_bytes(4)).'.png';
        $image = imagecreatetruecolor(40, 40);
        imagepng($image, $logo);

        $crawler = $this->get('/admin/hraci/'.$id.'/upravit');
        $form = $crawler->selectButton('Uložit změny')->form(['tym' => '__custom', 'vlastni_tym' => 'SK Slavia Praha']);
        $field = $form['logo'];
        self::assertInstanceOf(FileFormField::class, $field);
        $field->upload($logo);
        $this->client->submit($form);
        $crawler = $this->client->followRedirect();

        $this->assertFlash('Změny u hráče Lipina_07 jsou uložené.');
        $row = $this->dashboard()->player(Game::Fifa, $id);
        self::assertNull($row->teamCode);
        self::assertSame('SK Slavia Praha', $row->customTeamName);
        self::assertStringStartsWith('uploads/teams/', (string) $row->customTeamLogo);
        self::assertStringContainsString('/uploads/teams/', (string) $crawler->filter('#hrac-'.$id.' .a-player__logo img')->attr('src'));
        self::assertSame('SK Slavia Praha', $crawler->filter('#hrac-'.$id.' .a-player__team')->text());

        $crawler = $this->get('/admin/hraci/'.$id.'/upravit');
        self::assertSame('__custom', $crawler->filter('select[name="tym"] option[selected]')->attr('value'));
        $this->press($crawler, 'Uložit změny', ['odebrat_logo' => true]);
        self::assertNull($this->dashboard()->player(Game::Fifa, $id)->customTeamLogo);
        unlink($logo);
    }

    public function testRejectedUploadShowsTheSaveError(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');
        $crawler = $this->get('/admin/hraci/'.$id.'/upravit');

        $tooLarge = new UploadedFile(__FILE__, 'logo.png', 'image/png', \UPLOAD_ERR_INI_SIZE, true);
        $this->client->request('POST', '/admin/hraci/'.$id.'/upravit', [
            '_token' => $this->csrfToken($crawler), 'prezdivka' => 'Lipina_07', 'tym' => '__custom', 'vlastni_tym' => 'Slavia',
            'jmeno' => 'Jan', 'prijmeni' => 'Novák', 'email' => 'jan@example.test',
        ], ['logo' => $tooLarge]);
        $this->client->followRedirect();

        $this->assertFlash('Uložení se nepovedlo (možná je logo moc velké).', 'error');
    }

    public function testFifthSeedIsRefused(): void
    {
        $this->signIn();
        $ids = [];
        foreach (['ARS', 'BAR', 'RMA', 'LIV', 'BVB'] as $code) {
            $ids[] = $this->register('Hrac_'.$code, $code);
        }
        foreach (\array_slice($ids, 0, 4) as $id) {
            $this->press($this->get('/admin/hraci/'.$id.'/upravit'), 'Uložit změny', ['nasazeny' => true]);
            $this->assertFlash(sprintf('Změny u hráče %s jsou uložené.', $this->dashboard()->player(Game::Fifa, $id)->nickname));
        }

        $this->press($this->get('/admin/hraci/'.$ids[4].'/upravit'), 'Uložit změny', ['nasazeny' => true]);

        $this->assertFlash('Nasazení můžou být maximálně 4 hráči (jeden do každé skupiny).', 'error');
        self::assertFalse($this->dashboard()->player(Game::Fifa, $ids[4])->seeded);
    }

    public function testDeleteAsksFirst(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');

        $crawler = $this->get('/admin/hraci/'.$id.'/smazat');
        self::assertSelectorTextSame('#hrac-'.$id.' .a-confirm', 'Opravdu smazat?');
        self::assertSame(1, $this->playerCount());

        $this->press($crawler, 'Ano, smazat', scope: '#hrac-'.$id);

        $this->assertFlash('Lipina_07 byl smazán, tým je znovu volný.');
        self::assertSame(0, $this->playerCount());
        self::assertSelectorTextSame('.a-empty', 'Zatím se nikdo nepřihlásil.');
    }

    public function testDrawnPlayerCannotBeDeleted(): void
    {
        $this->signIn();
        $this->drawn();
        $id = $this->dashboard()->players(Game::Fifa)[0]->id;

        $this->press($this->get('/admin/hraci/'.$id.'/smazat'), 'Ano, smazat');

        $this->assertFlash('Hráč už je rozlosovaný. Nejdřív zruš losování, nebo mu jen změň tým.', 'error');
        self::assertSame(24, $this->playerCount());
    }

    public function testUnknownOrForeignPlayerIsNotFound(): void
    {
        $this->signIn();
        $id = $this->register('Lipina_07', 'ARS');

        $this->client->request('GET', '/admin/hraci/'.Uuid::v7().'/upravit');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/admin/hraci/nonsense/upravit');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/admin/hraci/'.$id.'/upravit?hra=nhl');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAnonymisedCustomTeamPlayerStaysUsable(): void
    {
        $this->signIn();
        $result = $this->dispatch(new RegisterPlayerCommand(
            game: Game::Fifa,
            firstName: 'Tomáš',
            lastName: 'Novák',
            email: 'tomas.novak@example.test',
            phone: null,
            age: 19,
            nickname: 'Lipina_07',
            teamCode: null,
            customTeam: true,
            customTeamName: 'Novákovi FC',
            parentalConsent: false,
            gdprConsent: true,
        ));
        self::assertInstanceOf(RegistrationResult::class, $result);
        $id = $result->playerId;
        $this->dispatch(new AnonymizeEditionCommand('zimni-edice-2027'));

        foreach (['/', '/admin', '/admin/export/hraci.csv'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertStringNotContainsString('Novák', (string) $this->client->getResponse()->getContent(), $url);
        }
        $crawler = $this->get('/admin/hraci/'.$id.'/upravit');
        self::assertSelectorNotExists('#upravit input[name="email"]');
        self::assertSelectorTextContains('#upravit .a-note', 'Osobní údaje jsou smazané');

        // The custom team name was wiped too: the organiser types a new one or picks a catalog team.
        $crawler = $this->press($crawler, 'Uložit změny', ['prezdivka' => 'Lipina']);
        $this->assertFlash('Napiš název vlastního týmu.', 'error');
        $this->press($crawler, 'Uložit změny', ['prezdivka' => 'Lipina', 'popisek' => 'Vítěz 2027', 'tym' => 'ARS']);
        $this->assertFlash('Změny u hráče Lipina jsou uložené.');

        $row = $this->dashboard()->player(Game::Fifa, $id);
        self::assertSame(['Lipina', 'Vítěz 2027', 'ARS', null, true], [$row->nickname, $row->note, $row->teamCode, $row->email, $row->anonymized]);
    }

    public function testCsvExports(): void
    {
        $this->signIn();
        $this->register('Lipina_07', 'ARS');

        $this->client->request('GET', '/admin/export/hraci.csv');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
        self::assertStringContainsString('attachment; filename=', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        $csv = (string) $this->client->getResponse()->getContent();
        self::assertStringStartsWith("\u{FEFF}", $csv);
        self::assertStringContainsString('Lipina_07', $csv);

        $this->client->request('GET', '/admin/export/vysledky.csv');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
    }

    private function register(string $nickname, string $team): Uuid
    {
        $result = $this->dispatch(new RegisterPlayerCommand(
            game: Game::Fifa,
            firstName: 'Tomáš',
            lastName: 'Novák',
            email: strtolower($nickname).'@example.test',
            phone: '777 123 456',
            age: 19,
            nickname: $nickname,
            teamCode: $team,
            customTeam: false,
            customTeamName: null,
            parentalConsent: false,
            gdprConsent: true,
        ));
        self::assertInstanceOf(RegistrationResult::class, $result);

        return $result->playerId;
    }
}
