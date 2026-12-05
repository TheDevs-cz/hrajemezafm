<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdminUser;
use Doctrine\ORM\EntityManagerInterface;

final readonly class AdminUserRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(AdminUser $user): void
    {
        $this->entityManager->persist($user);
    }

    public function findByEmail(string $email): ?AdminUser
    {
        return $this->entityManager->getRepository(AdminUser::class)->findOneBy(['email' => mb_strtolower(trim($email))]);
    }
}
