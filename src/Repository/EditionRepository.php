<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Edition;
use App\Exception\EditionNotFound;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;

final readonly class EditionRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Edition $edition): void
    {
        $this->entityManager->persist($edition);
    }

    public function getActive(): Edition
    {
        return $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Edition::class, 'e')
            ->where('e.isActive = true')
            ->getQuery()
            ->getOneOrNullResult() ?? throw new EditionNotFound();
    }

    public function getBySlug(string $slug): Edition
    {
        return $this->entityManager->getRepository(Edition::class)->findOneBy(['slug' => $slug]) ?? throw new EditionNotFound();
    }

    /**
     * Locks the active edition row (SELECT … FOR UPDATE) until the command transaction ends.
     * Every write of an edition calls this first, so writes of one edition never interleave.
     */
    public function lockActiveForWrite(): Edition
    {
        return $this->lock('e.isActive = true', []);
    }

    public function lockForWrite(string $slug): Edition
    {
        return $this->lock('e.slug = :slug', ['slug' => $slug]);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function lock(string $condition, array $parameters): Edition
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Edition::class, 'e')
            ->where($condition);
        foreach ($parameters as $name => $value) {
            $query->setParameter($name, $value);
        }

        $edition = $query->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();

        return $edition instanceof Edition ? $edition : throw new EditionNotFound();
    }
}
