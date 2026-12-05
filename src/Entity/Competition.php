<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\BracketMatchNotReady;
use App\Exception\CompetitionAlreadyDrawn;
use App\Exception\CompetitionNotDrawn;
use App\Exception\GroupsAlreadyClosed;
use App\Exception\GroupsIncomplete;
use App\Exception\GroupsNotClosed;
use App\Exception\TieWinnerRequired;
use App\Service\Identity\ProvideIdentity;
use App\Tournament\Bracket\BracketClearing;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketResolver;
use App\Tournament\Bracket\BracketResult;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Bracket\BracketView;
use App\Tournament\DrawEntrant;
use App\Tournament\Game;
use App\Tournament\GroupDraw;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use App\Tournament\Score;
use App\Tournament\StandingRow;
use App\Tournament\StandingsCalculator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Random\Randomizer;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * One game of an edition (FIFA Cup or NHL Cup): group slots, group results and both brackets.
 * All tournament rules that need this state are enforced here; the algorithms live in App\Tournament.
 */
#[ORM\Entity]
#[ORM\Table(name: 'competition')]
#[ORM\UniqueConstraint(name: 'uniq_competition_edition_game', columns: ['edition_id', 'game'])]
class Competition
{
    public const int MAX_PLAYERS = 24;

    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $drawnAt = null;

    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $groupsClosedAt = null;

    /**
     * Final group order stored when the groups close, so later algorithm changes never reshuffle a running bracket.
     *
     * @var array<string, list<string>>|null player ids by group letter, 1st..6th
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    public private(set) ?array $groupRankingsSnapshot = null;

    /** @var Collection<int, GroupSlot> */
    #[ORM\OneToMany(targetEntity: GroupSlot::class, mappedBy: 'competition', cascade: ['persist'], orphanRemoval: true)]
    private Collection $slots;

    /** @var Collection<int, MatchResult> */
    #[ORM\OneToMany(targetEntity: MatchResult::class, mappedBy: 'competition', cascade: ['persist'], orphanRemoval: true)]
    private Collection $results;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\ManyToOne(targetEntity: Edition::class)]
        #[ORM\JoinColumn(name: 'edition_id', referencedColumnName: 'id', nullable: false)]
        public private(set) Edition $edition,
        #[ORM\Column(length: 10, enumType: Game::class)]
        public private(set) Game $game,
    ) {
        $this->slots = new ArrayCollection();
        $this->results = new ArrayCollection();
    }

    public function isDrawn(): bool
    {
        return null !== $this->drawnAt;
    }

    public function areGroupsClosed(): bool
    {
        return null !== $this->groupsClosedAt;
    }

    /**
     * @param list<Player> $players all players of the competition in registration order (seed order matters)
     */
    public function draw(array $players, Randomizer $randomizer, ProvideIdentity $identity, \DateTimeImmutable $now): void
    {
        if ($this->isDrawn()) {
            throw new CompetitionAlreadyDrawn();
        }

        $playersById = [];
        $entrants = [];
        foreach ($players as $player) {
            $playersById[$player->id->toRfc4122()] = $player;
            $entrants[] = new DrawEntrant($player->id->toRfc4122(), $player->seeded);
        }

        $this->results->clear();
        foreach (GroupDraw::draw($entrants, $randomizer) as $letter => $playerIds) {
            foreach ($playerIds as $index => $playerId) {
                $this->slots->add(new GroupSlot($identity->next(), $this, GroupLetter::from($letter), $index + 1, $playersById[$playerId]));
            }
        }

        $this->drawnAt = $now;
        $this->groupsClosedAt = null;
        $this->groupRankingsSnapshot = null;
    }

    public function cancelDraw(): void
    {
        $this->assertDrawn();

        $this->slots->clear();
        $this->results->clear();
        $this->drawnAt = null;
        $this->groupsClosedAt = null;
        $this->groupRankingsSnapshot = null;
    }

    /**
     * @return array<int, Player> players by position 1..6, empty before the draw
     */
    public function slotPlayers(GroupLetter $group): array
    {
        $players = [];
        foreach ($this->slots as $slot) {
            if ($slot->groupLetter === $group) {
                $players[$slot->position] = $slot->player;
            }
        }
        ksort($players);

        return $players;
    }

    public function groupOf(Player $player): ?GroupLetter
    {
        foreach ($this->slots as $slot) {
            if ($slot->player === $player) {
                return $slot->groupLetter;
            }
        }

        return null;
    }

    /**
     * @return array<int, ?string> player ids by position 1..6
     */
    public function positions(GroupLetter $group): array
    {
        $positions = array_fill(1, 6, null);
        foreach ($this->slotPlayers($group) as $position => $player) {
            $positions[$position] = $player->id->toRfc4122();
        }

        return $positions;
    }

    /**
     * @return array<int, Score> by match number 1..15
     */
    public function groupResults(GroupLetter $group): array
    {
        $scores = [];
        foreach ($this->results as $result) {
            if (MatchStage::Group === $result->stage && str_starts_with($result->matchKey, $group->value)) {
                $scores[(int) substr($result->matchKey, 1)] = $result->score();
            }
        }

        return $scores;
    }

    /**
     * @return list<StandingRow>
     */
    public function standings(GroupLetter $group): array
    {
        return StandingsCalculator::calculate($this->positions($group), $this->groupResults($group));
    }

    public function playedGroupMatches(): int
    {
        return $this->results->filter(static fn (MatchResult $result): bool => MatchStage::Group === $result->stage)->count();
    }

    public function recordGroupResult(GroupLetter $group, int $matchNumber, Score $score, ?string $actor, ProvideIdentity $identity, \DateTimeImmutable $now): void
    {
        $this->assertDrawn();
        if ($this->areGroupsClosed()) {
            throw GroupsAlreadyClosed::forEditing();
        }

        $key = self::groupMatchKey($group, $matchNumber);
        $existing = $this->findResult(MatchStage::Group, $key);
        if (null !== $existing) {
            $existing->change($score->home, $score->away, null, $actor, $now);

            return;
        }

        $this->results->add(new MatchResult($identity->next(), $this, MatchStage::Group, $key, $score->home, $score->away, null, $actor, $now));
    }

    public function deleteGroupResult(GroupLetter $group, int $matchNumber): void
    {
        $this->assertDrawn();
        if ($this->areGroupsClosed()) {
            throw GroupsAlreadyClosed::forDeleting();
        }

        $this->removeResult(MatchStage::Group, self::groupMatchKey($group, $matchNumber));
    }

    public function closeGroups(\DateTimeImmutable $now): void
    {
        $this->assertDrawn();
        if ($this->areGroupsClosed()) {
            throw GroupsAlreadyClosed::forClosing();
        }

        $missing = count(GroupLetter::cases()) * GroupSchedule::MATCH_COUNT - $this->playedGroupMatches();
        if ($missing > 0) {
            throw new GroupsIncomplete($missing);
        }

        $snapshot = [];
        foreach (GroupLetter::cases() as $group) {
            $snapshot[$group->value] = array_map(
                static fn (StandingRow $row): string => (string) $row->playerId,
                $this->standings($group),
            );
        }

        $this->groupRankingsSnapshot = $snapshot;
        $this->groupsClosedAt = $now;
        $this->clearBracketResults();
    }

    public function reopenGroups(): void
    {
        $this->assertClosed();

        $this->groupRankingsSnapshot = null;
        $this->groupsClosedAt = null;
        $this->clearBracketResults();
    }

    public function bracket(BracketType $type): BracketView
    {
        $stage = MatchStage::ofBracket($type);
        $results = [];
        foreach ($this->results as $result) {
            if ($result->stage === $stage) {
                $results[$result->matchKey] = $result->bracketResult();
            }
        }

        return BracketResolver::resolve($type, $this->areGroupsClosed() ? $this->groupRankingsSnapshot : null, $results);
    }

    /**
     * Saves the result and deletes every result that depends on it (prototype DOWN map), even when nothing changed.
     */
    public function recordBracketResult(BracketType $type, BracketKey $key, BracketResult $result, ?string $actor, ProvideIdentity $identity, \DateTimeImmutable $now): void
    {
        $this->assertClosed();
        if ($result->isDraw() && null === $result->tieWinner) {
            throw new TieWinnerRequired();
        }
        if (!$this->bracket($type)->match($key)->ready) {
            throw new BracketMatchNotReady();
        }

        $stage = MatchStage::ofBracket($type);
        $tieWinner = $result->isDraw() ? $result->tieWinner : null;
        $existing = $this->findResult($stage, $key->value);
        if (null !== $existing) {
            $existing->change($result->home, $result->away, $tieWinner, $actor, $now);
        } else {
            $this->results->add(new MatchResult($identity->next(), $this, $stage, $key->value, $result->home, $result->away, $tieWinner, $actor, $now));
        }

        $this->clearDownstream($stage, $key);
    }

    public function deleteBracketResult(BracketType $type, BracketKey $key): void
    {
        $this->assertClosed();

        $stage = MatchStage::ofBracket($type);
        $this->removeResult($stage, $key->value);
        $this->clearDownstream($stage, $key);
    }

    public static function groupMatchKey(GroupLetter $group, int $matchNumber): string
    {
        return $group->value.GroupSchedule::match($matchNumber)->number;
    }

    private function assertDrawn(): void
    {
        if (!$this->isDrawn()) {
            throw new CompetitionNotDrawn();
        }
    }

    private function assertClosed(): void
    {
        if (!$this->areGroupsClosed()) {
            throw new GroupsNotClosed();
        }
    }

    private function findResult(MatchStage $stage, string $key): ?MatchResult
    {
        foreach ($this->results as $result) {
            if ($result->stage === $stage && $result->matchKey === $key) {
                return $result;
            }
        }

        return null;
    }

    private function removeResult(MatchStage $stage, string $key): void
    {
        $result = $this->findResult($stage, $key);
        if (null !== $result) {
            $this->results->removeElement($result);
        }
    }

    private function clearDownstream(MatchStage $stage, BracketKey $key): void
    {
        foreach (BracketClearing::downstreamOf($key) as $downstream) {
            $this->removeResult($stage, $downstream->value);
        }
    }

    private function clearBracketResults(): void
    {
        foreach ($this->results->toArray() as $result) {
            if (MatchStage::Group !== $result->stage) {
                $this->results->removeElement($result);
            }
        }
    }
}
