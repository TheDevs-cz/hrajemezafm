<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Team;
use App\Tournament\Game;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TeamRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function findActiveByCode(Game $game, string $code): ?Team
    {
        return $this->entityManager->getRepository(Team::class)->findOneBy(['game' => $game, 'code' => $code, 'active' => true]);
    }

    /**
     * @return list<Team> active catalog teams of the game in display order
     */
    public function listActive(Game $game): array
    {
        return $this->entityManager->getRepository(Team::class)->findBy(['game' => $game, 'active' => true], ['position' => 'ASC']);
    }
}
