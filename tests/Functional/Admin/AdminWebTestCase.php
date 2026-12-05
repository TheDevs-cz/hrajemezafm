<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Command\DrawGroups\DrawGroupsCommand;
use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Entity\AdminUser;
use App\Query\AdminDashboardQuery;
use App\Service\Demo\DemoTournament;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Uid\Uuid;

/**
 * Admin pages against the real test database (dama/doctrine-test-bundle rolls back every test).
 * States are prepared through the command bus and the demo tools; the action under test goes through HTTP.
 */
abstract class AdminWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    protected function signIn(string $role = AdminUser::ROLE_ADMIN): AdminUser
    {
        $user = new AdminUser(Uuid::v7(), strtolower(substr($role, 5)).'@example.test', '', [$role], new \DateTimeImmutable());
        $entityManager = $this->service(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();
        $this->client->loginUser($user);

        return $user;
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

    protected function dashboard(): AdminDashboardQuery
    {
        $this->service(EntityManagerInterface::class)->clear();

        return $this->service(AdminDashboardQuery::class);
    }

    protected function connection(): Connection
    {
        return $this->service(Connection::class);
    }

    /**
     * 24 demo players (every third one reserved), drawn.
     */
    protected function drawn(Game $game = Game::Fifa): void
    {
        $this->demo()->fillPlayers($game);
        $this->dispatch(new DrawGroupsCommand($game));
    }

    /**
     * Drawn, all 60 group results 2:1, groups closed.
     */
    protected function closed(Game $game = Game::Fifa): void
    {
        $this->drawn($game);
        foreach (GroupLetter::cases() as $group) {
            for ($number = 1; $number <= GroupSchedule::MATCH_COUNT; ++$number) {
                $this->dispatch(new RecordGroupResultCommand($game, $group, $number, 2, 1));
            }
        }
        $this->dispatch(new CloseGroupsCommand($game));
    }

    protected function get(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful(sprintf('GET %s', $url));

        return $crawler;
    }

    /**
     * Submits the form of the button with this label (inside $scope when given) and follows the redirect.
     *
     * @param array<string, mixed> $values
     */
    protected function press(Crawler $crawler, string $button, array $values = [], ?string $scope = null): Crawler
    {
        $context = null !== $scope ? $crawler->filter($scope) : $crawler;
        self::assertGreaterThan(0, $context->count(), sprintf('Scope "%s" not found.', $scope));
        $buttons = $context->selectButton($button);
        self::assertGreaterThan(0, $buttons->count(), sprintf('Button „%s“ not found.', $button));
        $this->client->submit($buttons->form(), $values);
        self::assertResponseRedirects(null, 302, sprintf('„%s“ redirects (PRG).', $button));

        return $this->client->followRedirect();
    }

    protected function assertFlash(string $message, string $type = 'ok'): void
    {
        self::assertSelectorTextSame('.a-flash--'.$type.' > span', $message);
    }

    protected function csrfToken(Crawler $crawler): string
    {
        return (string) $crawler->filter('input[name="_token"]')->first()->attr('value');
    }

    protected function playerCount(Game $game = Game::Fifa): int
    {
        return (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM player p JOIN competition c ON c.id = p.competition_id WHERE c.game = ?', [$game->value]);
    }
}
