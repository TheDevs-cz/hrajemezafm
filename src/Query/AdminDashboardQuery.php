<?php

declare(strict_types=1);

namespace App\Query;

use App\Entity\Competition;
use App\Entity\Player;
use App\Exception\PlayerNotFound;
use App\Query\View\AdminBracketView;
use App\Query\View\AdminDrawView;
use App\Query\View\AdminGroupResults;
use App\Query\View\AdminPaymentView;
use App\Query\View\AdminPlayerRow;
use App\Query\View\AdminResultsView;
use App\Query\View\AdminStats;
use App\Query\View\EditionInfo;
use App\Query\View\PartnerView;
use App\Query\View\TeamOption;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Repository\PartnerRepository;
use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use App\Service\Text\CzechPlural;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use Symfony\Component\Uid\Uuid;

/**
 * Read side of the admin. Contains personal data: render only behind the admin firewall.
 */
final readonly class AdminDashboardQuery
{
    private const int TOTAL_GROUP_MATCHES = 4 * GroupSchedule::MATCH_COUNT;

    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private PlayerRepository $players,
        private TeamRepository $teams,
        private PartnerRepository $partners,
        private TournamentViewBuilder $views,
    ) {
    }

    public function edition(): EditionInfo
    {
        return $this->views->edition($this->editions->getActive());
    }

    public function payment(): AdminPaymentView
    {
        $edition = $this->editions->getActive();

        return new AdminPaymentView($edition->paymentAccount, $edition->paymentNote, $this->players->countAwaitingPaymentInstructions($edition));
    }

    public function stats(Game $game): AdminStats
    {
        $competition = $this->competition($game);
        $players = $this->players->listInCompetition($competition);
        $paid = count(array_filter($players, static fn (Player $player): bool => $player->isPaid()));

        return new AdminStats(
            count($players),
            Competition::MAX_PLAYERS,
            $paid,
            count($players) - $paid,
            $competition->isDrawn() ? $competition->playedGroupMatches() : null,
            self::TOTAL_GROUP_MATCHES,
        );
    }

    /**
     * @return list<AdminPlayerRow> in registration order
     */
    public function players(Game $game): array
    {
        $competition = $this->competition($game);
        $rows = [];
        foreach ($this->players->listInCompetition($competition) as $index => $player) {
            $rows[] = $this->playerRow($competition, $player, $index + 1);
        }

        return $rows;
    }

    public function player(Game $game, Uuid $id): AdminPlayerRow
    {
        foreach ($this->players($game) as $row) {
            if ($row->id === $id->toRfc4122()) {
                return $row;
            }
        }

        throw new PlayerNotFound();
    }

    /**
     * Catalog teams for the edit form: everything not held by another player of the competition.
     *
     * @return list<TeamOption>
     */
    public function teamOptions(Game $game, ?Uuid $forPlayer = null): array
    {
        $taken = [];
        foreach ($this->players->listInCompetition($this->competition($game)) as $player) {
            if (null !== $player->team && !$player->id->equals($forPlayer)) {
                $taken[$player->team->code] = true;
            }
        }

        $options = [];
        foreach ($this->teams->listActive($game) as $team) {
            if (!isset($taken[$team->code])) {
                $options[] = new TeamOption($team->code, $team->name);
            }
        }

        return $options;
    }

    public function draw(Game $game): AdminDrawView
    {
        $competition = $this->competition($game);
        $players = $this->players->listInCompetition($competition);
        $playersById = $this->views->indexById($players);
        $count = count($players);
        $unpaid = count(array_filter($players, static fn (Player $player): bool => !$player->isPaid()));

        $groups = [];
        if ($competition->isDrawn()) {
            foreach (GroupLetter::cases() as $letter) {
                $groups[] = $this->views->groupTable($competition, $letter, $competition->positions($letter), $playersById);
            }
        }

        return new AdminDrawView(
            $competition->isDrawn(),
            !$competition->isDrawn() && Competition::MAX_PLAYERS === $count,
            $this->drawStatusNote($count, $unpaid),
            Competition::MAX_PLAYERS === $count && 0 === $unpaid,
            $groups,
            $this->cancelDrawConfirmation($competition->playedGroupMatches()),
        );
    }

    public function results(Game $game): AdminResultsView
    {
        $competition = $this->competition($game);
        $playersById = $this->views->indexById($this->players->listInCompetition($competition));
        $played = $competition->playedGroupMatches();

        $groups = [];
        if ($competition->isDrawn()) {
            foreach (GroupLetter::cases() as $letter) {
                $groups[] = new AdminGroupResults($letter, $this->views->groupMatches($competition, $letter, $competition->positions($letter), $playersById));
            }
        }

        $missing = self::TOTAL_GROUP_MATCHES - $played;

        return new AdminResultsView(
            $competition->isDrawn(),
            $competition->areGroupsClosed(),
            $played,
            self::TOTAL_GROUP_MATCHES,
            $groups,
            $competition->isDrawn() && !$competition->areGroupsClosed() && 0 === $missing,
            0 === $missing
                ? 'Všechny zápasy jsou zapsané.'
                : CzechPlural::choose($missing, 'Zbývá zapsat {n} zápas.', 'Zbývají zapsat {n} zápasy.', 'Zbývá zapsat {n} zápasů.'),
        );
    }

    public function brackets(Game $game): AdminBracketView
    {
        $competition = $this->competition($game);
        $playersById = $this->views->indexById($this->players->listInCompetition($competition));

        return new AdminBracketView(
            $competition->areGroupsClosed(),
            $this->views->bracket($competition, BracketType::Main, $playersById),
            $this->views->bracket($competition, BracketType::Losers, $playersById),
        );
    }

    /**
     * @return list<PartnerView>
     */
    public function partners(): array
    {
        return array_map($this->views->partner(...), $this->partners->listInEdition($this->editions->getActive()));
    }

    private function competition(Game $game): Competition
    {
        return $this->competitions->get($this->editions->getActive(), $game);
    }

    private function playerRow(Competition $competition, Player $player, int $number): AdminPlayerRow
    {
        $fullName = trim($player->firstName.' '.$player->lastName);

        return new AdminPlayerRow(
            $player->id->toRfc4122(),
            $number,
            $player->registrationNumber,
            $player->nickname,
            $player->note,
            $this->views->playerEmblem($player),
            $player->team?->code,
            $player->customTeamName,
            $player->customTeamLogo,
            $player->firstName,
            $player->lastName,
            '' !== $fullName ? $fullName : '—',
            $player->email,
            $player->phone,
            $player->age,
            $player->isMinor(),
            $player->parentalConsent,
            $player->status,
            $player->seeded,
            $player->createdAt,
            null !== $player->anonymizedAt,
            $competition->groupOf($player),
        );
    }

    private function drawStatusNote(int $count, int $unpaid): string
    {
        $missing = Competition::MAX_PLAYERS - $count;

        return match (true) {
            $missing > 0 => CzechPlural::choose($missing, 'Chybí ještě {n} hráč do 24.', 'Chybí ještě {n} hráči do 24.', 'Chybí ještě {n} hráčů do 24.'),
            $missing < 0 => 'Přihlášeno je víc než 24 hráčů, někoho odeber.',
            $unpaid > 0 => CzechPlural::choose(
                $unpaid,
                'Pozor: {n} hráč ještě nezaplatil. Losovat jde i tak.',
                'Pozor: {n} hráči ještě nezaplatili. Losovat jde i tak.',
                'Pozor: {n} hráčů ještě nezaplatilo. Losovat jde i tak.',
            ),
            default => 'Všech 24 hráčů je přihlášeno a zaplaceno.',
        };
    }

    private function cancelDrawConfirmation(int $played): string
    {
        return 0 === $played
            ? 'Opravdu zrušit losování?'
            : CzechPlural::choose(
                $played,
                'Smaže se i {n} zapsaný výsledek. Opravdu?',
                'Smažou se i {n} zapsané výsledky. Opravdu?',
                'Smaže se i {n} zapsaných výsledků. Opravdu?',
            );
    }
}
