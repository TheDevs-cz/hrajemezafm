<?php

declare(strict_types=1);

namespace App\Tests\Functional\Public;

use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Controller\Public\RegistrationFormTimer;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Mime\Email;

final class RegistrationTest extends PublicWebTestCase
{
    public function testHappyPath(): void
    {
        $this->submit($this->form(['email' => 'Tomas.Novak@Example.test', 'nickname' => 'Lipina_07', 'team' => 'ARS']));

        self::assertResponseStatusCodeSame(303);
        $location = (string) $this->client->getResponse()->headers->get('Location');
        self::assertStringStartsWith('http://localhost/?', $location);
        self::assertStringEndsWith('#prihlaska', $location);
        $this->assertNoCookies('POST /prihlaska');

        $player = $this->connection()->fetchAssociative("SELECT p.status, p.nickname, t.code FROM player p JOIN team t ON t.id = p.team_id WHERE p.email_canonical = 'tomas.novak@example.test'");
        self::assertSame(['status' => 'reserved', 'nickname' => 'Lipina_07', 'code' => 'ARS'], $player);

        $recipients = array_map(static fn (Email $email): string => $email->getTo()[0]->getAddress(), $this->queuedEmails());
        sort($recipients);
        self::assertSame(['Tomas.Novak@Example.test', 'admin@example.test'], $recipients);

        $crawler = $this->client->request('GET', $location);
        self::assertResponseIsSuccessful();
        $this->assertNoCookies('GET success page');
        self::assertSelectorTextSame('.form-success__title', 'Přihláška odeslána');
        self::assertSelectorTextSame('.form-success__text', 'Díky, Lipina_07! Tým Arsenal máš v rezervaci. Oficiálně tě zapíšeme po zaplacení startovného 350 Kč.');
        self::assertSelectorTextContains('.team-item--reserved .team-item__main', 'Arsenal');
        self::assertNotContains('ARS', $this->teamOptions($crawler));
        self::assertSame('', $crawler->filter('input[name="registration[nickname]"]')->attr('value'), 'The form starts empty again.');
    }

    public function testCustomTeam(): void
    {
        $this->submit($this->form(['game' => 'nhl', 'nickname' => 'Rys_FM', 'team' => '__jiny', 'customTeamName' => '  HC Frýdek-Místek ']));

        self::assertResponseStatusCodeSame(303);
        self::assertSame(1, $this->playerCount());
        $this->client->request('GET', (string) $this->client->getResponse()->headers->get('Location'));
        self::assertSelectorExists('body.theme-nhl');
        self::assertSelectorTextSame('.form-success__text', 'Díky, Rys_FM! Tým HC Frýdek-Místek máš v rezervaci. Oficiálně tě zapíšeme po zaplacení startovného 350 Kč.');
        self::assertSelectorTextSame('.band__sub', 'Zbývá 32 týmů');
    }

    public function testTamperedSuccessUrlShowsNothing(): void
    {
        $this->submit($this->form(['nickname' => 'Lipina_07']));
        $location = (string) $this->client->getResponse()->headers->get('Location');

        $this->client->request('GET', str_replace('Lipina_07', 'Hacker', $location));

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.form-success');
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidForms(): iterable
    {
        yield 'no first name' => [['firstName' => '  '], 'Vyplň jméno a příjmení.'];
        yield 'no last name' => [['lastName' => ''], 'Vyplň jméno a příjmení.'];
        yield 'bad e-mail' => [['email' => 'tomas@example'], 'Zkontroluj e-mail.'];
        yield 'e-mail the mailer refuses' => [['email' => 'tomas,jan@example.test'], 'Zkontroluj e-mail.'];
        yield 'no nickname' => [['nickname' => ' '], 'Vyplň přezdívku (PSN).'];
        yield 'no team' => [['team' => ''], 'Vyber tým, za který chceš hrát.'];
        yield 'no custom team name' => [['team' => '__jiny', 'customTeamName' => ' '], 'Napiš, za jaký tým chceš hrát.'];
        yield 'bad age' => [['age' => '3'], 'Zkontroluj věk.'];
        yield 'age not a number' => [['age' => 'abc'], 'Zkontroluj věk.'];
        yield 'minor without consent' => [['age' => '16'], 'Hráči do 18 let potřebují souhlas rodiče, zaškrtni ho prosím.'];
        yield 'no gdpr consent' => [['gdprConsent' => ''], 'Potvrď souhlas se zpracováním osobních údajů.'];
        yield 'team of the other game' => [['team' => 'BOS'], 'Tenhle tým v soutěži není, vyber prosím jiný.'];
        yield 'nickname too long' => [['nickname' => str_repeat('x', 61)], 'Přezdívka může mít nejvýš 60 znaků.'];
        yield 'first-check order: name before e-mail' => [['firstName' => '', 'email' => 'x'], 'Vyplň jméno a příjmení.'];
    }

    /**
     * @param array<string, string> $overrides
     */
    #[DataProvider('invalidForms')]
    public function testValidationErrorKeepsTheValues(array $overrides, string $message): void
    {
        $form = $this->form(['firstName' => 'Tomáš', 'phone' => '777 123 456', ...$overrides]);

        $crawler = $this->submitAndExpectError($form, $message);

        self::assertSame(0, $this->playerCount());
        self::assertSame([], $this->queuedEmails());
        self::assertSame($form['firstName'], $crawler->filter('input[name="registration[firstName]"]')->attr('value'));
        self::assertSame($form['email'], $crawler->filter('input[name="registration[email]"]')->attr('value'));
        self::assertSame($form['nickname'], $crawler->filter('input[name="registration[nickname]"]')->attr('value'));
        self::assertSame($form['started_at'], $crawler->filter('input[name="registration[started_at]"]')->attr('value'), 'The original start time is kept.');
        self::assertSame('' !== $form['gdprConsent'], null !== $crawler->filter('input[name="registration[gdprConsent]"]')->attr('checked'));
    }

    public function testMinorWithConsentIsRegistered(): void
    {
        $this->submit($this->form(['age' => '16', 'parentalConsent' => '1']));

        self::assertResponseStatusCodeSame(303);
        self::assertSame(1, $this->playerCount());
    }

    public function testDuplicateEmailAcrossGames(): void
    {
        $this->register(Game::Fifa, 'ARS', ['email' => 'jakub@example.test']);

        $this->submitAndExpectError($this->form(['game' => 'nhl', 'team' => 'PIT', 'email' => ' JAKUB@example.test ']), 'Tento e-mail už je přihlášený. Hrát se dá jen jedna hra.');
        self::assertSelectorExists('body.theme-nhl');
        self::assertSame(1, $this->playerCount());
    }

    public function testTeamTakenMeanwhile(): void
    {
        $this->register(Game::Fifa, 'ARS');

        $crawler = $this->submitAndExpectError($this->form(['team' => 'ARS']), 'Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.');

        self::assertNotContains('ARS', $this->teamOptions($crawler), 'The re-rendered form offers only free teams.');
        self::assertSame(1, $this->playerCount());
    }

    public function testFullCompetition(): void
    {
        $this->demo()->fillPlayers(Game::Fifa);

        $this->submitAndExpectError($this->form(['team' => '__jiny', 'customTeamName' => 'SK Slavia Praha']), 'Tahle soutěž je už plná.');
        self::assertSame(24, $this->playerCount());
    }

    public function testClosedRegistration(): void
    {
        $this->dispatch(new SetRegistrationOpenCommand(false));

        $this->submit($this->form());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorNotExists('form.reg-form');
        self::assertSelectorTextContains('.form-closed', 'Přihlášky jsou teď uzavřené');
        self::assertSame(0, $this->playerCount());
    }

    public function testHoneypotPretendsSuccessWithoutSaving(): void
    {
        $this->submit($this->form(['website' => 'https://spam.example', 'nickname' => 'Bot', 'team' => 'PSG']));

        self::assertResponseStatusCodeSame(303);
        self::assertSame(0, $this->playerCount());
        self::assertSame([], $this->queuedEmails());
        $this->client->request('GET', (string) $this->client->getResponse()->headers->get('Location'));
        self::assertSelectorTextSame('.form-success__text', 'Díky, Bot! Tým Paris Saint-Germain máš v rezervaci. Oficiálně tě zapíšeme po zaplacení startovného 350 Kč.');
    }

    /**
     * @return iterable<string, array{\Closure(RegistrationFormTimer): string}>
     */
    public static function tooFast(): iterable
    {
        yield 'just rendered' => [static fn (RegistrationFormTimer $timer): string => $timer->issue()];
        yield 'missing' => [static fn (): string => ''];
        yield 'forged' => [static fn (): string => (time() - 60).'.'.str_repeat('a', 64)];
        yield 'plain timestamp' => [static fn (): string => (string) (time() - 60)];
    }

    /**
     * @param \Closure(RegistrationFormTimer): string $startedAt
     */
    #[DataProvider('tooFast')]
    public function testMinimumFillTime(\Closure $startedAt): void
    {
        $crawler = $this->submitAndExpectError($this->form(['started_at' => $startedAt($this->service(RegistrationFormTimer::class))]), 'Přihláška odešla moc rychle. Zkontroluj údaje a odešli ji prosím znovu.');

        self::assertSame(0, $this->playerCount());
        $carried = (string) $crawler->filter('input[name="registration[started_at]"]')->attr('value');
        self::assertMatchesRegularExpression('/^\d+\.[0-9a-f]{64}$/', $carried, 'The re-rendered form carries a valid start time.');
    }

    public function testExpiredFormIsSentBackWithTheValuesAndAFreshTimer(): void
    {
        $timer = $this->service(RegistrationFormTimer::class);
        $form = $this->form(['started_at' => $timer->issue(new \DateTimeImmutable(sprintf('-%d seconds', RegistrationFormTimer::MAX_SECONDS + 60)))]);

        $crawler = $this->submitAndExpectError($form, 'Formulář vypršel, odešli ho prosím znovu.');

        self::assertSame(0, $this->playerCount());
        self::assertSame($form['email'], $crawler->filter('input[name="registration[email]"]')->attr('value'));
        self::assertSame($form['nickname'], $crawler->filter('input[name="registration[nickname]"]')->attr('value'));
        $fresh = (string) $crawler->filter('input[name="registration[started_at]"]')->attr('value');
        self::assertNotSame($form['started_at'], $fresh);
        self::assertFalse($timer->isExpired($fresh));

        // Sending the form again right away goes through: the visitor is not punished for the old tab.
        $this->submit([...$form, 'started_at' => $fresh]);
        self::assertResponseStatusCodeSame(303);
        self::assertSame(1, $this->playerCount());
    }

    public function testFormJustInsideTheTimeLimitIsAccepted(): void
    {
        $timer = $this->service(RegistrationFormTimer::class);

        $this->submit($this->form(['started_at' => $timer->issue(new \DateTimeImmutable(sprintf('-%d seconds', RegistrationFormTimer::MAX_SECONDS - 60)))]));

        self::assertResponseStatusCodeSame(303);
        self::assertSame(1, $this->playerCount());
    }

    public function testRateLimitPerClientIp(): void
    {
        for ($i = 0; $i < 8; ++$i) {
            $this->submit($this->form(['website' => 'spam']));
            self::assertResponseStatusCodeSame(303);
        }

        $this->submitAndExpectError($this->form(), 'Z tohoto připojení teď přišlo moc přihlášek. Zkus to prosím za pár minut znovu.', 429);
        self::assertTrue($this->client->getResponse()->headers->has('Retry-After'));
        self::assertSame(0, $this->playerCount());

        // Another address is not affected.
        $this->submit($this->form(), ['HTTP_SEC_FETCH_SITE' => 'same-origin', 'REMOTE_ADDR' => '10.20.30.40']);
        self::assertResponseStatusCodeSame(303);
        self::assertSame(1, $this->playerCount());
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function forgedRequests(): iterable
    {
        yield 'cross-site' => [[], ['HTTP_SEC_FETCH_SITE' => 'cross-site']];
        yield 'foreign origin' => [[], ['HTTP_ORIGIN' => 'https://evil.example']];
        yield 'no origin information' => [[], []];
        yield 'double-submit token without its cookie' => [['_token' => str_repeat('A', 24)], []];
    }

    /**
     * @param array<string, string> $overrides
     * @param array<string, string> $server
     */
    #[DataProvider('forgedRequests')]
    public function testCsrfFailure(array $overrides, array $server): void
    {
        $this->submit($this->form($overrides), $server);

        self::assertResponseStatusCodeSame(403);
        self::assertSelectorTextSame('.form-error', 'Formulář se nepodařilo ověřit. Odešli ho prosím znovu.');
        self::assertSame(0, $this->playerCount());
    }

    public function testCsrfAcceptsOriginHeaderAndDoubleSubmitCookie(): void
    {
        $this->submit($this->form(), ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseStatusCodeSame(303);

        // What csrf_protection_controller.js does: a random token in the field and the same in a cookie name.
        $token = str_repeat('B', 24);
        $this->client->getCookieJar()->set(new Cookie('csrf-token_'.$token, 'csrf-token'));
        $this->submit($this->form(['_token' => $token, 'team' => 'PSG']), []);
        self::assertResponseStatusCodeSame(303);
        self::assertSame(2, $this->playerCount());
    }

    public function testMalformedInput(): void
    {
        $this->client->request('POST', '/prihlaska', ['registration' => 'nonsense'], [], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseStatusCodeSame(400);

        $form = $this->form();
        $this->client->request('POST', '/prihlaska', ['registration' => ['firstName' => ['x'], ...array_diff_key($form, ['firstName' => true])]], [], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextSame('.form-error', 'Vyplň jméno a příjmení.');
    }

    /**
     * @param array<string, string> $form
     */
    private function submitAndExpectError(array $form, string $message, int $status = 422): Crawler
    {
        $this->submit($form);

        self::assertResponseStatusCodeSame($status);
        $this->assertNoCookies('POST /prihlaska');
        self::assertSelectorTextSame('.form-error', $message);
        $crawler = $this->client->getCrawler();
        self::assertNull($crawler->filter('.form-error')->attr('hidden'));
        self::assertSame($form['game'], $crawler->filter('select[name="registration[game]"] option[selected]')->attr('value'));

        return $crawler;
    }

    /**
     * @return list<string>
     */
    private function teamOptions(Crawler $crawler): array
    {
        return $crawler->filter('select[name="registration[team]"] option')->each(static fn (Crawler $option): string => (string) $option->attr('value'));
    }

    /**
     * @return list<Email>
     */
    private function queuedEmails(): array
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $emails = [];
        foreach ($transport->getSent() as $envelope) {
            $message = $envelope->getMessage();
            self::assertInstanceOf(SendEmailMessage::class, $message);
            $email = $message->getMessage();
            self::assertInstanceOf(Email::class, $email);
            $emails[] = $email;
        }

        return $emails;
    }
}
