<?php

declare(strict_types=1);

namespace App\Console;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use App\Service\Identity\ProvideIdentity;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\StreamableInputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Creates an admin account, or updates the password and role of an existing one.
 * The password is read from stdin so it never appears in the shell history or the process list.
 */
#[AsCommand(name: 'app:admin:create', description: 'Create or update an admin account (password from stdin)')]
final readonly class CreateAdminUserCommand
{
    private const array ROLES = [AdminUser::ROLE_ADMIN, AdminUser::ROLE_SCORER];
    private const int MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private AdminUserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(
        InputInterface $input,
        SymfonyStyle $io,
        #[Argument(description: 'Login e-mail')]
        string $email,
        #[Option(description: 'ROLE_ADMIN (správce) or ROLE_SCORER (zapisovatel)')]
        string $role = AdminUser::ROLE_ADMIN,
        #[Option(description: 'Read the password from stdin (required)')]
        bool $passwordStdin = false,
    ): int {
        $email = mb_strtolower(trim($email));
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('Invalid e-mail address.');

            return Command::INVALID;
        }
        if (!\in_array($role, self::ROLES, true)) {
            $io->error(sprintf('Unknown role "%s". Use %s.', $role, implode(' or ', self::ROLES)));

            return Command::INVALID;
        }
        if (!$passwordStdin) {
            $io->error('Pass the password on stdin with --password-stdin.');

            return Command::INVALID;
        }

        $stream = $input instanceof StreamableInputInterface ? $input->getStream() : null;
        $password = trim((string) stream_get_contents($stream ?? \STDIN));
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error(sprintf('The password must have at least %d characters.', self::MIN_PASSWORD_LENGTH));

            return Command::INVALID;
        }

        $user = $this->users->findByEmail($email);
        $created = null === $user;
        if (null === $user) {
            $user = new AdminUser($this->identity->next(), $email, '', [$role], \DateTimeImmutable::createFromInterface($this->clock->now()));
            $this->users->save($user);
        }
        $user->update($this->passwordHasher->hashPassword($user, $password), [$role]);
        $this->entityManager->flush();

        $io->success(sprintf('%s %s with %s.', $created ? 'Created' : 'Updated', $email, $role));

        return Command::SUCCESS;
    }
}
