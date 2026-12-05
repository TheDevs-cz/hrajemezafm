<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Organiser account. ROLE_ADMIN (správce) includes ROLE_SCORER (zapisovatel: results and brackets only).
 */
#[ORM\Entity]
#[ORM\Table(name: 'admin_user')]
#[ORM\UniqueConstraint(name: 'uniq_admin_user_email', columns: ['email'])]
class AdminUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_ADMIN = 'ROLE_ADMIN';
    public const string ROLE_SCORER = 'ROLE_SCORER';

    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $lastLoginAt = null;

    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\Column(length: 180)]
        public private(set) string $email,
        #[ORM\Column]
        public private(set) string $password,
        #[ORM\Column(type: Types::JSON)]
        public private(set) array $roles,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * @param list<string> $roles
     */
    public function update(string $passwordHash, array $roles): void
    {
        $this->password = $passwordHash;
        $this->roles = $roles;
    }

    public function recordLogin(\DateTimeImmutable $now): void
    {
        $this->lastLoginAt = $now;
    }

    public function getUserIdentifier(): string
    {
        \assert('' !== $this->email);

        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    /**
     * Keeps only a hash of the password hash in the session, so a stolen session file does not leak it.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data['password'] = hash('crc32c', $this->password);

        return $data;
    }
}
