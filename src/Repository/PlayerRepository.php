<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Competition;
use App\Entity\Edition;
use App\Entity\Player;
use App\Entity\PlayerStatus;
use App\Entity\Team;
use App\Exception\PlayerNotFound;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Uid\Uuid;

final readonly class PlayerRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Player $player): void
    {
        $this->entityManager->persist($player);
    }

    public function remove(Player $player): void
    {
        $this->entityManager->remove($player);
    }

    public function get(Uuid $id): Player
    {
        return $this->entityManager->find(Player::class, $id) ?? throw new PlayerNotFound();
    }

    /**
     * Reloads the player with a row lock (SELECT … FOR UPDATE). Needs an open transaction.
     */
    public function getForUpdate(Uuid $id): Player
    {
        $player = $this->get($id);
        $this->entityManager->refresh($player, LockMode::PESSIMISTIC_WRITE);

        return $player;
    }

    /**
     * A player of the given edition (admin commands only touch the active edition).
     */
    public function getInEdition(Edition $edition, Uuid $id): Player
    {
        $player = $this->get($id);

        return $player->edition === $edition ? $player : throw new PlayerNotFound();
    }

    /**
     * @return list<Player> in registration order (created_at, then id), which is also the draw order
     */
    public function listInCompetition(Competition $competition): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('p', 't')
            ->from(Player::class, 'p')
            ->leftJoin('p.team', 't')
            ->where('p.competition = :competition')
            ->orderBy('p.createdAt', \SortDirection::Ascending)
            ->addOrderBy('p.id', \SortDirection::Ascending)
            ->setParameter('competition', $competition->id)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Player>
     */
    public function listInEdition(Edition $edition): array
    {
        return $this->entityManager->getRepository(Player::class)->findBy(['edition' => $edition], ['createdAt' => 'ASC', 'id' => 'ASC']);
    }

    /**
     * Reserved players of the edition (both games) who have not received the bank account yet.
     * Same rule as Player::awaitsPaymentInstructions().
     *
     * @return list<Player> in registration order
     */
    public function listAwaitingPaymentInstructions(Edition $edition): array
    {
        return $this->awaitingPaymentInstructions($edition)
            ->select('p')
            ->orderBy('p.createdAt', \SortDirection::Ascending)
            ->addOrderBy('p.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function countAwaitingPaymentInstructions(Edition $edition): int
    {
        return (int) $this->awaitingPaymentInstructions($edition)->select('COUNT(p.id)')->getQuery()->getSingleScalarResult();
    }

    public function countInCompetition(Competition $competition): int
    {
        return $this->entityManager->getRepository(Player::class)->count(['competition' => $competition]);
    }

    public function countSeeded(Competition $competition, ?Player $except = null): int
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Player::class, 'p')
            ->where('p.competition = :competition')
            ->andWhere('p.seeded = true')
            ->setParameter('competition', $competition->id);

        if (null !== $except) {
            $query->andWhere('p.id != :except')->setParameter('except', $except->id);
        }

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function isEmailRegistered(Edition $edition, string $canonicalEmail, ?Player $except = null): bool
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Player::class, 'p')
            ->where('p.edition = :edition')
            ->andWhere('p.emailCanonical = :email')
            ->setParameter('edition', $edition->id)
            ->setParameter('email', $canonicalEmail);

        if (null !== $except) {
            $query->andWhere('p.id != :except')->setParameter('except', $except->id);
        }

        return (int) $query->getQuery()->getSingleScalarResult() > 0;
    }

    public function isTeamTaken(Competition $competition, Team $team, ?Player $except = null): bool
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Player::class, 'p')
            ->where('p.competition = :competition')
            ->andWhere('p.team = :team')
            ->setParameter('competition', $competition->id)
            ->setParameter('team', $team->id);

        if (null !== $except) {
            $query->andWhere('p.id != :except')->setParameter('except', $except->id);
        }

        return (int) $query->getQuery()->getSingleScalarResult() > 0;
    }

    private function awaitingPaymentInstructions(Edition $edition): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()
            ->from(Player::class, 'p')
            ->where('p.edition = :edition')
            ->andWhere('p.status = :reserved')
            ->andWhere('p.anonymizedAt IS NULL')
            ->andWhere('p.email IS NOT NULL')
            ->andWhere('p.paymentInstructionsSentAt IS NULL')
            ->setParameter('edition', $edition->id)
            ->setParameter('reserved', PlayerStatus::Reserved);
    }
}
