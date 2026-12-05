<?php

declare(strict_types=1);

namespace App\Tests\Functional\Public;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Command\DrawGroups\DrawGroupsCommand;
use App\Command\EditPlayer\EditPlayerCommand;
use App\Command\RecordBracketResult\RecordBracketResultCommand;
use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Command\RegisterPlayer\RegisterPlayerCommand;
use App\Command\RegisterPlayer\RegistrationResult;
use App\Controller\Public\RegistrationFormTimer;
use App\Query\AdminDashboardQuery;
use App\Query\PublicTournamentQuery;
use App\Service\Demo\DemoTournament;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\TieWinner;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Uid\Uuid;

/**
 * Public pages against the real test database (dama/doctrine-test-bundle rolls back every test).
 * Tournament states are built through the command bus and the demo tools, like an organiser would.
 */
abstract class PublicWebTestCase extends WebTestCase
{
    private static int $sequence = 0;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        // The registration limiter keeps its state in a filesystem cache that outlives tests and runs.
        self::getContainer()->get('cache.rate_limiter')->clear();
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    protected function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    protected function dispatch(object $command): mixed
    {
        return self::getContainer()->get('command.bus')->dispatch($command)->last(HandledStamp::class)?->getResult();
    }

    protected function demo(): DemoTournament
    {
        return $this->service(DemoTournament::class);
    }

    protected function connection(): Connection
    {
        return $this->service(Connection::class);
    }

    /**
     * @param array<string, mixed> $overrides named arguments of RegisterPlayerCommand
     */
    protected function register(Game $game, ?string $teamCode = null, array $overrides = []): Uuid
    {
        $n = ++self::$sequence;
        $teamCode ??= $this->service(PublicTournamentQuery::class)->freeTeams($game)[0]->code;

        $result = $this->dispatch(new RegisterPlayerCommand(...[
            'game' => $game,
            'firstName' => 'Jan',
            'lastName' => 'Novák',
            'email' => sprintf('hrac%d@example.test', $n),
            'phone' => '777 000 000',
            'age' => 25,
            'nickname' => 'Hrac'.$n,
            'teamCode' => $teamCode,
            'customTeam' => false,
            'customTeamName' => null,
            'parentalConsent' => false,
            'gdprConsent' => true,
            ...$overrides,
        ]));
        self::assertInstanceOf(RegistrationResult::class, $result);

        return $result->playerId;
    }

    protected function seed(Game $game, Uuid $playerId): void
    {
        $row = $this->service(AdminDashboardQuery::class)->player($game, $playerId);

        $this->dispatch(new EditPlayerCommand(
            playerId: $playerId,
            nickname: $row->nickname,
            note: $row->note,
            firstName: $row->firstName,
            lastName: $row->lastName,
            email: (string) $row->email,
            phone: $row->phone,
            age: $row->age,
            parentalConsent: $row->parentalConsent,
            teamCode: $row->teamCode,
            customTeam: null === $row->teamCode,
            customTeamName: $row->customTeamName,
            customTeamLogo: null,
            removeCustomTeamLogo: false,
            seeded: true,
        ));
    }

    /**
     * 24 players, drawn, the first $results matches of group A played 2:1.
     */
    protected function drawnWithResults(Game $game, int $results = 5): void
    {
        $this->demo()->fillPlayers($game);
        $this->dispatch(new DrawGroupsCommand($game));
        for ($number = 1; $number <= $results; ++$number) {
            $this->dispatch(new RecordGroupResultCommand($game, GroupLetter::A, $number, 2, 1));
        }
    }

    /**
     * 24 players, all group matches played, groups closed, main quarter-final 1 drawn 2:2 and won on penalties by
     * the away player, the rest of both brackets random.
     */
    protected function closedWithBracketResults(Game $game): void
    {
        $this->demo()->fillPlayers($game);
        $this->dispatch(new DrawGroupsCommand($game));
        $this->demo()->randomGroupResults($game);
        $this->dispatch(new CloseGroupsCommand($game));
        $this->dispatch(new RecordBracketResultCommand($game, BracketType::Main, BracketKey::Q1, 2, 2, TieWinner::Away));
        $this->demo()->randomBracketResults($game);
    }

    /**
     * A valid form submission. started_at is signed 10 s in the past, so the minimum fill time is met.
     *
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    protected function form(array $overrides = []): array
    {
        $n = ++self::$sequence;

        return [
            'game' => 'fifa',
            'firstName' => 'Tomáš',
            'lastName' => 'Novák',
            'email' => sprintf('tomas%d@example.test', $n),
            'phone' => '777 123 456',
            'age' => '19',
            'nickname' => 'Lipina_'.$n,
            'team' => 'ARS',
            'customTeamName' => '',
            'gdprConsent' => '1',
            'website' => '',
            'started_at' => $this->service(RegistrationFormTimer::class)->issue(new \DateTimeImmutable('-10 seconds')),
            '_token' => 'csrf-token',
            ...$overrides,
        ];
    }

    /**
     * POST /prihlaska like a browser on the same site (Sec-Fetch-Site satisfies the stateless CSRF check).
     *
     * @param array<string, string> $form
     * @param array<string, string> $server
     */
    protected function submit(array $form, array $server = ['HTTP_SEC_FETCH_SITE' => 'same-origin']): void
    {
        $this->client->request('POST', '/prihlaska', ['registration' => $form], [], $server);
    }

    protected function playerCount(): int
    {
        return (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM player');
    }

    protected function assertNoCookies(string $url): void
    {
        self::assertSame([], $this->client->getResponse()->headers->getCookies(), sprintf('%s must not set a cookie.', $url));
    }
}
