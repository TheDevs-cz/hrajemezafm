<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\AdminUser;
use App\Entity\Competition;
use App\Entity\Edition;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Tournament\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Uid\Uuid;

/**
 * Runs against the real test database. dama/doctrine-test-bundle rolls back every test.
 */
abstract class IntegrationTestCase extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function dispatchCommand(object $command): mixed
    {
        /** @var MessageBusInterface $bus */
        $bus = self::getContainer()->get('command.bus');

        return $bus->dispatch($command)->last(HandledStamp::class)?->getResult();
    }

    protected function entityManager(): EntityManagerInterface
    {
        return $this->serviceOf(EntityManagerInterface::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    public function serviceOf(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    protected function tournament(): TournamentBuilder
    {
        return new TournamentBuilder($this);
    }

    protected function activeEdition(): Edition
    {
        $this->entityManager()->clear();

        return $this->serviceOf(EditionRepository::class)->getActive();
    }

    /**
     * A fresh copy from the database (clears the identity map first).
     */
    protected function competition(Game $game): Competition
    {
        return $this->serviceOf(CompetitionRepository::class)->get($this->activeEdition(), $game);
    }

    protected function signInAs(string $email, string $role = AdminUser::ROLE_ADMIN): void
    {
        $user = new AdminUser(Uuid::v7(), $email, 'not-a-hash', [$role], new \DateTimeImmutable());
        $this->serviceOf(TokenStorageInterface::class)->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }

    /**
     * @param \Closure(): mixed        $action
     * @param class-string<\Throwable> $exception
     */
    protected function assertFails(\Closure $action, string $exception, ?string $message = null): void
    {
        try {
            $action();
        } catch (\Throwable $thrown) {
            self::assertInstanceOf($exception, $thrown, $thrown->getMessage());
            if (null !== $message) {
                self::assertSame($message, $thrown->getMessage());
            }

            return;
        }

        self::fail(sprintf('Expected %s to be thrown.', $exception));
    }
}
