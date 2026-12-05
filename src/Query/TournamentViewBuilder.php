<?php

declare(strict_types=1);

namespace App\Query;

use App\Entity\Competition;
use App\Entity\Edition;
use App\Entity\Partner;
use App\Entity\Player;
use App\Entity\Team;
use App\Query\View\BracketBoard;
use App\Query\View\BracketMatchCard;
use App\Query\View\BracketSide;
use App\Query\View\EditionInfo;
use App\Query\View\GroupMatchView;
use App\Query\View\GroupTable;
use App\Query\View\MatchSide;
use App\Query\View\PartnerView;
use App\Query\View\PlayerLabel;
use App\Query\View\StandingsRowView;
use App\Query\View\TeamBadge;
use App\Query\View\TeamEmblem;
use App\Tournament\Bracket\BracketMatchView;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Bracket\Participant;
use App\Tournament\DrawEntrant;
use App\Tournament\GroupDraw;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use App\Tournament\StandingsCalculator;
use App\Tournament\TieWinner;

/**
 * Turns entities and domain results into the readonly views the templates render.
 */
final readonly class TournamentViewBuilder
{
    private const string CUSTOM_BADGE_BACKGROUND = '#2b3550';
    private const string CUSTOM_BADGE_FOREGROUND = '#ffffff';
    private const string CUSTOM_BADGE_ACCENT = '#8a96b5';

    public function edition(Edition $edition): EditionInfo
    {
        return new EditionInfo($edition->name, $edition->slug, $edition->eventDate, $edition->venue, $edition->entryFeeCzk, $edition->registrationOpen);
    }

    public function catalogEmblem(Team $team): TeamEmblem
    {
        return new TeamEmblem(
            $team->name,
            $team->logo,
            new TeamBadge($team->code, $team->badgeBackground, $team->badgeForeground, $team->badgeAccent),
            $team->code,
        );
    }

    public function playerEmblem(Player $player): TeamEmblem
    {
        if (null !== $player->team) {
            return $this->catalogEmblem($player->team);
        }

        $name = $player->teamName();
        // Prototype ES.team: the first three letters of the custom name, upper-cased.
        $code = mb_strtoupper(mb_substr((string) preg_replace('/[^A-Za-zÀ-ž]/u', '', $name), 0, 3));

        return new TeamEmblem(
            $name,
            $player->customTeamLogo,
            new TeamBadge($code, self::CUSTOM_BADGE_BACKGROUND, self::CUSTOM_BADGE_FOREGROUND, self::CUSTOM_BADGE_ACCENT),
            null,
        );
    }

    public function playerLabel(Player $player): PlayerLabel
    {
        return new PlayerLabel(
            $player->id->toRfc4122(),
            $player->displayName(),
            $player->note ?? $player->teamName(),
            $this->playerEmblem($player),
        );
    }

    public function partner(Partner $partner): PartnerView
    {
        return new PartnerView($partner->id->toRfc4122(), $partner->name, $partner->url, $partner->logo, $partner->type);
    }

    /**
     * Player ids by position for one group: the drawn slots, or before the draw the seed at position 1.
     *
     * @param list<Player> $players of the competition in registration order
     *
     * @return array<int, ?string>
     */
    public function positions(Competition $competition, array $players, GroupLetter $group): array
    {
        if ($competition->isDrawn()) {
            return $competition->positions($group);
        }

        $entrants = array_map(static fn (Player $player): DrawEntrant => new DrawEntrant($player->id->toRfc4122(), $player->seeded), $players);

        return GroupDraw::preDrawPositions($entrants)[$group->value];
    }

    /**
     * @param array<string, Player> $playersById
     * @param array<int, ?string>   $positions
     */
    public function groupTable(Competition $competition, GroupLetter $group, array $positions, array $playersById): GroupTable
    {
        $rows = [];
        foreach (StandingsCalculator::calculate($positions, $competition->groupResults($group)) as $row) {
            $rows[] = new StandingsRowView(
                $row->rank,
                $row->position,
                $this->labelOf($row->playerId, $playersById),
                $row->played,
                $row->won,
                $row->drawn,
                $row->lost,
                $row->goalsFor,
                $row->goalsAgainst,
                $row->goalDiff,
                $row->points,
            );
        }

        return new GroupTable($group, $competition->isDrawn(), $rows);
    }

    /**
     * @param array<string, Player> $playersById
     * @param array<int, ?string>   $positions
     *
     * @return list<GroupMatchView> the 15 matches in number order
     */
    public function groupMatches(Competition $competition, GroupLetter $group, array $positions, array $playersById): array
    {
        $scores = $competition->groupResults($group);
        $side = function (int $position) use ($group, $positions, $playersById): MatchSide {
            $player = $this->labelOf($positions[$position] ?? null, $playersById);

            return new MatchSide($player, $player->nickname ?? sprintf('Hráč %s%d', $group->value, $position), $position);
        };

        $matches = [];
        foreach (GroupSchedule::matches() as $match) {
            $matches[] = new GroupMatchView($match->number, $match->round, $side($match->homePosition), $side($match->awayPosition), $scores[$match->number] ?? null);
        }

        return $matches;
    }

    /**
     * @param array<string, Player> $playersById
     */
    public function bracket(Competition $competition, BracketType $type, array $playersById): BracketBoard
    {
        $view = $competition->bracket($type);
        $cards = [];
        foreach ($view->matches as $key => $match) {
            $cards[$key] = new BracketMatchCard(
                $match->key,
                $match->name,
                $this->bracketSide($match, $match->home, true, $playersById),
                $this->bracketSide($match, $match->away, false, $playersById),
                $match->ready,
                null !== $match->result,
            );
        }

        return new BracketBoard($type, $cards, $this->labelOf($view->champion, $playersById), $this->labelOf($view->thirdPlace, $playersById));
    }

    /**
     * @param list<Player> $players
     *
     * @return array<string, Player>
     */
    public function indexById(array $players): array
    {
        $index = [];
        foreach ($players as $player) {
            $index[$player->id->toRfc4122()] = $player;
        }

        return $index;
    }

    /**
     * @param array<string, Player> $playersById
     */
    private function bracketSide(BracketMatchView $match, Participant $participant, bool $home, array $playersById): BracketSide
    {
        $result = $match->result;
        $score = null === $result ? null : ($home ? $result->home : $result->away);
        $tieBreakSide = $home ? TieWinner::Home : TieWinner::Away;

        return new BracketSide(
            $this->labelOf($participant->playerId, $playersById),
            $participant->label,
            $score,
            null !== $result && $result->isDraw() && $result->tieWinner === $tieBreakSide,
            null !== $participant->playerId && $participant->playerId === $match->winnerId,
        );
    }

    /**
     * @param array<string, Player> $playersById
     */
    private function labelOf(?string $playerId, array $playersById): ?PlayerLabel
    {
        $player = null === $playerId ? null : ($playersById[$playerId] ?? null);

        return null === $player ? null : $this->playerLabel($player);
    }
}
