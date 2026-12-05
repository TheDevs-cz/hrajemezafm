<?php

declare(strict_types=1);

namespace App\Service\Demo;

use App\Entity\Competition;
use App\Entity\Edition;
use App\Entity\Player;
use App\Entity\PlayerTeam;
use App\Entity\Team;
use App\Event\DomainEventsSubscriber;
use App\Exception\CompetitionNotDrawn;
use App\Exception\GroupsAlreadyClosed;
use App\Exception\GroupsNotClosed;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Repository\PartnerRepository;
use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use App\Service\Identity\ProvideIdentity;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketResult;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use App\Tournament\Score;
use App\Tournament\TieWinner;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Random\Randomizer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Helpers to click through a whole tournament without real players (brief §6.7). Only on a test instance:
 * every method refuses to run unless APP_TEST_TOOLS=1. Demo data never sends e-mails.
 */
final readonly class DemoTournament
{
    public const string ACTOR = 'demo';
    private const int MAX_GOALS = 4;

    /** The prototype's demo nicknames. */
    private const array NICKNAMES = ['Lipina_07', 'Valcir99', 'Stovky_King', 'RysFM', 'Polarka88', 'Beskydy_Boy', 'Ostravice10', 'FM_Legend', 'Misteck', 'Frydek_23', 'GoalMachine', 'PuckMaster', 'Hattrick_CZ', 'Kubik', 'Zlaty_Hattrick', 'LukasFM', 'Tondaa', 'Mates_FC', 'Dominator', 'Kanonyr', 'Bek_7', 'Sniper19', 'Brankar1', 'NoLookPass', 'Kapitan', 'Rychlik'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private PlayerRepository $players,
        private TeamRepository $teams,
        private PartnerRepository $partners,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
        private Randomizer $randomizer,
        private DomainEventsSubscriber $domainEvents,
        #[Autowire(service: 'event.bus')]
        private MessageBusInterface $eventBus,
        #[Autowire(env: 'bool:APP_TEST_TOOLS')]
        private bool $enabled,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Fills free catalog teams with demo players until the competition has 24. Every third one stays reserved.
     *
     * @return int number of players added
     */
    public function fillPlayers(Game $game): int
    {
        return $this->transactional(function (Edition $edition) use ($game): int {
            $competition = $this->competitions->get($edition, $game);
            $taken = [];
            foreach ($this->players->listInCompetition($competition) as $player) {
                if (null !== $player->team) {
                    $taken[$player->team->code] = true;
                }
            }
            $freeTeams = array_values(array_filter($this->teams->listActive($game), static fn (Team $team): bool => !isset($taken[$team->code])));

            $missing = Competition::MAX_PLAYERS - $this->players->countInCompetition($competition);
            $added = 0;
            for ($n = 0; $n < $missing && isset($freeTeams[$n]); ++$n) {
                $this->players->save($this->demoPlayer($edition, $competition, $freeTeams[$n], $n));
                ++$added;
            }

            return $added;
        });
    }

    public function payAll(Game $game): void
    {
        $this->transactional(function (Edition $edition) use ($game): void {
            foreach ($this->players->listInCompetition($this->competitions->get($edition, $game)) as $player) {
                $player->markPaid($this->now(), notifyPlayer: false);
            }
        });
    }

    /**
     * Random scores 0–4 for every group match without a result.
     */
    public function randomGroupResults(Game $game): void
    {
        $this->transactional(function (Edition $edition) use ($game): void {
            $competition = $this->competitions->get($edition, $game);
            if (!$competition->isDrawn()) {
                throw new CompetitionNotDrawn();
            }
            if ($competition->areGroupsClosed()) {
                throw GroupsAlreadyClosed::forClosing();
            }

            foreach (GroupLetter::cases() as $group) {
                $entered = $competition->groupResults($group);
                foreach (GroupSchedule::matches() as $match) {
                    if (!isset($entered[$match->number])) {
                        $competition->recordGroupResult($group, $match->number, new Score($this->goals(), $this->goals()), self::ACTOR, $this->identity, $this->now());
                    }
                }
            }
        });
    }

    /**
     * Random results for every bracket match without one, round by round, in both brackets.
     */
    public function randomBracketResults(Game $game): void
    {
        $this->transactional(function (Edition $edition) use ($game): void {
            $competition = $this->competitions->get($edition, $game);
            if (!$competition->areGroupsClosed()) {
                throw new GroupsNotClosed();
            }

            foreach (BracketType::cases() as $type) {
                foreach (BracketKey::cases() as $key) {
                    $match = $competition->bracket($type)->match($key);
                    if (null !== $match->result || !$match->ready) {
                        continue;
                    }
                    $home = $this->goals();
                    $away = $this->goals();
                    $tieWinner = $home === $away ? ($this->randomizer->getInt(0, 1) ? TieWinner::Home : TieWinner::Away) : null;
                    $competition->recordBracketResult($type, $key, new BracketResult($home, $away, $tieWinner), self::ACTOR, $this->identity, $this->now());
                }
            }
        });
    }

    /**
     * Deletes all players, results and partners of the active edition („Obnovit výchozí stav“).
     * The registration counter keeps counting, so variable symbols are never reused.
     */
    public function reset(): void
    {
        $this->transactional(function (Edition $edition): void {
            foreach (Game::cases() as $game) {
                $competition = $this->competitions->get($edition, $game);
                if ($competition->isDrawn()) {
                    $competition->cancelDraw();
                }
            }
            // Group slots must be gone before their players.
            $this->entityManager->flush();

            foreach ($this->players->listInEdition($edition) as $player) {
                $player->release();
                $this->players->remove($player);
            }
            foreach ($this->partners->listInEdition($edition) as $partner) {
                $partner->release();
                $this->partners->remove($partner);
            }
        });
    }

    /**
     * @template T
     *
     * @param \Closure(Edition): T $operation
     *
     * @return T
     */
    private function transactional(\Closure $operation): mixed
    {
        if (!$this->enabled) {
            throw new \LogicException('Test tools are disabled. Set APP_TEST_TOOLS=1 on a test instance to use them.');
        }

        // Not wrapInTransaction(): that closes the entity manager on a refused step, e.g. „Nejdřív uzavři skupiny“.
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $result = $operation($this->editions->lockActiveForWrite());
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            $this->entityManager->clear();
            $this->domainEvents->reset();

            throw $exception;
        }

        // Demo players record no registration or payment events, so this only deletes released logo files.
        foreach ($this->domainEvents->popBufferedEvents() as $event) {
            $this->eventBus->dispatch($event);
        }

        return $result;
    }

    private function demoPlayer(Edition $edition, Competition $competition, Team $team, int $n): Player
    {
        $registrationNumber = $edition->assignRegistrationNumber();
        $age = 14 + (3 * $n) % 25;
        $player = new Player(
            id: $this->identity->next(),
            competition: $competition,
            registrationNumber: $registrationNumber,
            team: PlayerTeam::catalog($team),
            nickname: self::NICKNAMES[$n % count(self::NICKNAMES)].($n + 1),
            firstName: 'Demo',
            lastName: 'Hráč '.($n + 1),
            email: sprintf('demo.%s.%d@example.test', $competition->game->value, $registrationNumber),
            phone: '700 000 '.(100 + $n),
            age: $age,
            parentalConsent: $age < Player::ADULT_AGE,
            gdprConsentAt: $this->now(),
            createdAt: $this->now(),
        );
        if (0 !== $n % 3) {
            $player->markPaid($this->now(), notifyPlayer: false);
        }

        return $player;
    }

    private function goals(): int
    {
        return $this->randomizer->getInt(0, self::MAX_GOALS);
    }

    private function now(): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface($this->clock->now());
    }
}
