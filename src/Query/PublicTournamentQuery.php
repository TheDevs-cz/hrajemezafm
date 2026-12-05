<?php

declare(strict_types=1);

namespace App\Query;

use App\Entity\Competition;
use App\Entity\Player;
use App\Entity\PartnerType;
use App\Entity\Team;
use App\Query\View\EditionInfo;
use App\Query\View\GroupDetail;
use App\Query\View\GroupRound;
use App\Query\View\PartnerList;
use App\Query\View\PublicOverview;
use App\Query\View\TeamOption;
use App\Query\View\TeamSection;
use App\Query\View\TeamState;
use App\Query\View\TeamTile;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Repository\PartnerRepository;
use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use App\Service\Text\CzechPlural;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\NhlDivision;
use App\Tournament\TeamTier;

/**
 * Read side of the public pages. Never exposes personal data (only nickname, note and team).
 */
final readonly class PublicTournamentQuery
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private PlayerRepository $players,
        private TeamRepository $teams,
        private PartnerRepository $partners,
        private TournamentViewBuilder $views,
    ) {
    }

    public function overview(Game $game): PublicOverview
    {
        $edition = $this->editions->getActive();
        $competition = $this->competitions->get($edition, $game);
        $players = $this->players->listInCompetition($competition);
        $playersById = $this->views->indexById($players);
        $states = $this->teamStates($players);

        $groups = [];
        foreach (GroupLetter::cases() as $letter) {
            $groups[] = $this->views->groupTable($competition, $letter, $this->views->positions($competition, $players, $letter), $playersById);
        }

        $catalog = $this->teams->listActive($game);
        $freeTeams = $this->freeTeamOptions($catalog, $states);

        return new PublicOverview(
            $game,
            $this->views->edition($edition),
            $this->teamSections($game, $catalog, $states),
            count($freeTeams),
            $this->freeTeamsLabel($game, count($freeTeams)),
            $freeTeams,
            count($players),
            count($players) >= Competition::MAX_PLAYERS,
            $groups,
            $this->views->bracket($competition, BracketType::Main, $playersById),
            $this->views->bracket($competition, BracketType::Losers, $playersById),
        );
    }

    public function groupDetail(Game $game, GroupLetter $letter): GroupDetail
    {
        $competition = $this->competitions->get($this->editions->getActive(), $game);
        $players = $this->players->listInCompetition($competition);
        $playersById = $this->views->indexById($players);
        $positions = $this->views->positions($competition, $players, $letter);

        $rounds = [];
        foreach ($this->views->groupMatches($competition, $letter, $positions, $playersById) as $match) {
            $rounds[$match->round][] = $match;
        }

        return new GroupDetail(
            $game,
            $letter,
            $competition->isDrawn(),
            $this->views->groupTable($competition, $letter, $positions, $playersById),
            array_map(static fn (int $round, array $matches): GroupRound => new GroupRound($round, $matches), array_keys($rounds), array_values($rounds)),
            sprintf('%s %d', $game->stationLabel(), $letter->number()),
            $game->matchMinutes(),
        );
    }

    public function partners(): PartnerList
    {
        $title = null;
        $others = [];
        foreach ($this->partners->listInEdition($this->editions->getActive()) as $partner) {
            if (null === $title && PartnerType::Title === $partner->type) {
                $title = $this->views->partner($partner);
                continue;
            }
            $others[] = $this->views->partner($partner);
        }

        return new PartnerList($title, $others);
    }

    /**
     * @return list<TeamOption> catalog teams of the game nobody holds yet
     */
    public function freeTeams(Game $game): array
    {
        $competition = $this->competitions->get($this->editions->getActive(), $game);

        return $this->freeTeamOptions($this->teams->listActive($game), $this->teamStates($this->players->listInCompetition($competition)));
    }

    public function edition(): EditionInfo
    {
        return $this->views->edition($this->editions->getActive());
    }

    /**
     * @param list<Player> $players
     *
     * @return array<string, TeamState> by catalog code; custom teams never block a catalog team
     */
    private function teamStates(array $players): array
    {
        $states = [];
        foreach ($players as $player) {
            if (null !== $player->team) {
                $states[$player->team->code] = $player->isPaid() ? TeamState::Paid : TeamState::Reserved;
            }
        }

        return $states;
    }

    /**
     * @param list<Team>               $catalog
     * @param array<string, TeamState> $states
     *
     * @return list<TeamOption>
     */
    private function freeTeamOptions(array $catalog, array $states): array
    {
        $options = [];
        foreach ($catalog as $team) {
            if (!isset($states[$team->code])) {
                $options[] = new TeamOption($team->code, $team->name);
            }
        }

        return $options;
    }

    /**
     * @param list<Team>               $catalog
     * @param array<string, TeamState> $states
     *
     * @return list<TeamSection>
     */
    private function teamSections(Game $game, array $catalog, array $states): array
    {
        $tiles = [];
        foreach ($catalog as $team) {
            $section = Game::Fifa === $game ? $team->tier?->label() : $team->division?->label();
            $tiles[$section ?? ''][] = new TeamTile($team->code, $this->views->catalogEmblem($team), $states[$team->code] ?? TeamState::Free);
        }

        $headings = Game::Fifa === $game
            ? array_map(static fn (TeamTier $tier): string => $tier->label(), TeamTier::cases())
            : array_map(static fn (NhlDivision $division): string => $division->label(), NhlDivision::cases());

        $sections = [];
        foreach ($headings as $heading) {
            if (isset($tiles[$heading])) {
                $sections[] = new TeamSection($heading, $tiles[$heading]);
            }
        }

        return $sections;
    }

    private function freeTeamsLabel(Game $game, int $count): string
    {
        return Game::Fifa === $game
            ? CzechPlural::choose($count, 'Zbývá {n} klub', 'Zbývají {n} kluby', 'Zbývá {n} klubů')
            : CzechPlural::choose($count, 'Zbývá {n} tým', 'Zbývají {n} týmy', 'Zbývá {n} týmů');
    }
}
