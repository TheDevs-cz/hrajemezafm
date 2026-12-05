<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Edition;
use App\Entity\Partner;
use App\Exception\PartnerNotFound;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class PartnerRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Partner $partner): void
    {
        $this->entityManager->persist($partner);
    }

    public function remove(Partner $partner): void
    {
        $this->entityManager->remove($partner);
    }

    public function getInEdition(Edition $edition, Uuid $id): Partner
    {
        $partner = $this->entityManager->find(Partner::class, $id);

        return null !== $partner && $partner->edition === $edition ? $partner : throw new PartnerNotFound();
    }

    /**
     * @return list<Partner> in display order
     */
    public function listInEdition(Edition $edition): array
    {
        return $this->entityManager->getRepository(Partner::class)->findBy(['edition' => $edition], ['position' => 'ASC', 'createdAt' => 'ASC']);
    }

    public function nextPosition(Edition $edition): int
    {
        return 1 + (int) $this->entityManager->createQueryBuilder()
            ->select('MAX(p.position)')
            ->from(Partner::class, 'p')
            ->where('p.edition = :edition')
            ->setParameter('edition', $edition->id)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
