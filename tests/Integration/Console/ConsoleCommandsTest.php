<?php

declare(strict_types=1);

namespace App\Tests\Integration\Console;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Console\DemoFillPlayersCommand;
use App\Entity\AdminUser;
use App\Event\DomainEventsSubscriber;
use App\Entity\Partner;
use App\Entity\Player;
use App\Repository\AdminUserRepository;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Repository\PartnerRepository;
use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use App\Service\Demo\DemoTournament;
use App\Service\Identity\ProvideIdentity;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Random\Randomizer;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ConsoleCommandsTest extends IntegrationTestCase
{
    public function testDemoToolsPlayAWholeTournamentWithoutEmails(): void
    {
        $this->tournament()->register(Game::Fifa, 'RMA');

        $this->console('app:demo:fill-players', ['game' => 'fifa'])->assertCommandIsSuccessful();
        self::assertSame(24, $this->entityManager()->getRepository(Player::class)->count([]));

        $this->console('app:demo:pay-all', ['game' => 'fifa'])->assertCommandIsSuccessful();
        self::assertSame(0, $this->entityManager()->getRepository(Player::class)->count(['paidAt' => null]));

        $this->tournament()->draw(Game::Fifa);
        $this->console('app:demo:random-group-results', ['game' => 'fifa'])->assertCommandIsSuccessful();
        self::assertSame(60, $this->competition(Game::Fifa)->playedGroupMatches());

        $refused = $this->console('app:demo:random-bracket-results', ['game' => 'fifa']);
        self::assertSame(Command::FAILURE, $refused->getStatusCode());
        self::assertStringContainsString('Nejdřív uzavři skupiny', $refused->getDisplay());

        $this->dispatchCommand(new CloseGroupsCommand(Game::Fifa));
        $this->console('app:demo:random-bracket-results', ['game' => 'fifa'])->assertCommandIsSuccessful();
        $competition = $this->competition(Game::Fifa);
        self::assertNotNull($competition->bracket(BracketType::Main)->champion);
        self::assertNotNull($competition->bracket(BracketType::Losers)->thirdPlace);

        // Only the one real registration sent e-mails (player + admin); demo data and payments never do.
        self::assertQueuedEmailCount(2);
        foreach ($this->entityManager()->getRepository(Player::class)->findBy(['nickname' => 'Lipina_071']) as $demo) {
            self::assertStringEndsWith('@example.test', (string) $demo->email);
        }

        $this->console('app:demo:reset')->assertCommandIsSuccessful();
        self::assertSame(0, $this->entityManager()->getRepository(Player::class)->count([]));
        self::assertSame(0, $this->entityManager()->getRepository(Partner::class)->count([]));
        self::assertFalse($this->competition(Game::Fifa)->isDrawn());
    }

    public function testDemoToolsRefuseWithoutTheTestToolsFlag(): void
    {
        $disabled = new DemoTournament(
            $this->serviceOf(EntityManagerInterface::class),
            $this->serviceOf(EditionRepository::class),
            $this->serviceOf(CompetitionRepository::class),
            $this->serviceOf(PlayerRepository::class),
            $this->serviceOf(TeamRepository::class),
            $this->serviceOf(PartnerRepository::class),
            $this->serviceOf(ProvideIdentity::class),
            $this->serviceOf(ClockInterface::class),
            new Randomizer(),
            $this->serviceOf(DomainEventsSubscriber::class),
            $this->serviceOf(MessageBusInterface::class),
            enabled: false,
        );
        $application = new Application(self::$kernel ?? throw new \LogicException());
        $application->addCommand(new DemoFillPlayersCommand($disabled));

        $tester = new CommandTester($application->find('app:demo:fill-players'));
        $tester->execute(['game' => 'fifa']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame(0, $this->entityManager()->getRepository(Player::class)->count([]));
        $this->assertFails(static fn () => $disabled->reset(), \LogicException::class);
    }

    public function testAdminCreateIsIdempotent(): void
    {
        $this->console('app:admin:create', ['email' => 'Spravce@Example.test', '--password-stdin' => true], "prvni-heslo-123\n")->assertCommandIsSuccessful();
        $updated = $this->console('app:admin:create', ['email' => 'spravce@example.test', '--role' => 'ROLE_SCORER', '--password-stdin' => true], "druhe-heslo-456\n");
        $updated->assertCommandIsSuccessful();
        self::assertStringContainsString('Updated spravce@example.test', $updated->getDisplay());

        $this->entityManager()->clear();
        $user = $this->serviceOf(AdminUserRepository::class)->findByEmail('spravce@example.test');
        self::assertInstanceOf(AdminUser::class, $user);
        self::assertSame(['ROLE_SCORER'], $user->getRoles());
        self::assertTrue($this->serviceOf(UserPasswordHasherInterface::class)->isPasswordValid($user, 'druhe-heslo-456'));
        self::assertSame(1, $this->entityManager()->getRepository(AdminUser::class)->count([]));
    }

    public function testAdminCreateValidatesInput(): void
    {
        self::assertSame(Command::INVALID, $this->console('app:admin:create', ['email' => 'x@example.test', '--role' => 'ROLE_USER', '--password-stdin' => true], "dlouhe-heslo-123\n")->getStatusCode());
        self::assertSame(Command::INVALID, $this->console('app:admin:create', ['email' => 'x@example.test', '--password-stdin' => true], "kratke\n")->getStatusCode());
        self::assertSame(Command::INVALID, $this->console('app:admin:create', ['email' => 'x@example.test'])->getStatusCode());
        self::assertSame(Command::INVALID, $this->console('app:admin:create', ['email' => 'nope', '--password-stdin' => true], "dlouhe-heslo-123\n")->getStatusCode());
        self::assertSame(0, $this->entityManager()->getRepository(AdminUser::class)->count([]));
    }

    public function testGdprAnonymisation(): void
    {
        $this->tournament()->register(Game::Fifa, 'RMA');

        $tester = $this->console('app:gdpr:anonymize-edition', ['slug' => 'zimni-edice-2027']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Anonymised 1 players', $tester->getDisplay());
        self::assertSame(0, $this->entityManager()->getRepository(Player::class)->count(['anonymizedAt' => null]));
    }

    /**
     * @param array<string, mixed> $input
     */
    private function console(string $name, array $input = [], ?string $stdin = null): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel ?? throw new \LogicException()))->find($name));
        if (null !== $stdin) {
            $tester->setInputs([$stdin]);
        }
        $tester->execute($input, ['interactive' => false]);

        return $tester;
    }
}
