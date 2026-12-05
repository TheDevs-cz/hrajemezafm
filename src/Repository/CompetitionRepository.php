<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Competition;
use App\Entity\Edition;
use App\Tournament\Game;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CompetitionRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Competition $competition): void
    {
        $this->entityManager->persist($competition);
    }

    /**
     * Loads the competition with its group slots (and their players) and results in one query.
     */
    public function get(Edition $edition, Game $game): Competition
    {
        $competition = $this->entityManager->createQueryBuilder()
            ->select('c', 's', 'p', 'r')
            ->from(Competition::class, 'c')
            ->leftJoin('c.slots', 's')
            ->leftJoin('s.player', 'p')
            ->leftJoin('c.results', 'r')
            ->where('c.edition = :edition')
            ->andWhere('c.game = :game')
            ->setParameter('edition', $edition->id)
            ->setParameter('game', $game)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$competition instanceof Competition) {
            throw new \LogicException(sprintf('Edition %s has no %s competition.', $edition->slug, $game->value));
        }

        return $competition;
    }
}
