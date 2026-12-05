<?php

declare(strict_types=1);

namespace App\Query;

use App\Entity\Competition;
use App\Entity\Player;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Csv\CsvWriter;
use App\Tournament\Bracket\BracketType;
use App\Tournament\Game;
use App\Tournament\GroupLetter;

/**
 * CSV exports of the active edition for the organisers (contain personal data).
 */
final readonly class ExportQuery
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private PlayerRepository $players,
        private TournamentViewBuilder $views,
    ) {
    }

    public function playersCsv(): string
    {
        $edition = $this->editions->getActive();
        $rows = [];
        foreach (Game::cases() as $game) {
            $competition = $this->competitions->get($edition, $game);
            foreach ($this->players->listInCompetition($competition) as $player) {
                $rows[] = [
                    $game->shortLabel(),
                    $player->registrationNumber,
                    $player->displayName(),
                    $player->firstName,
                    $player->lastName,
                    $player->email,
                    $player->phone,
                    $player->age,
                    $player->parentalConsent ? 'ano' : 'ne',
                    $player->teamName(),
                    $player->note,
                    $player->status->label(),
                    $player->seeded ? 'ano' : 'ne',
                    $competition->groupOf($player)?->value,
                    $player->createdAt->format('Y-m-d H:i'),
                    $player->paidAt?->format('Y-m-d H:i'),
                ];
            }
        }

        return CsvWriter::write(
            ['Soutěž', 'Variabilní symbol', 'Přezdívka', 'Jméno', 'Příjmení', 'E-mail', 'Telefon', 'Věk', 'Souhlas rodiče', 'Tým', 'Popisek', 'Stav', 'Nasazený', 'Skupina', 'Přihlášen', 'Zaplaceno'],
            $rows,
        );
    }

    public function resultsCsv(): string
    {
        $edition = $this->editions->getActive();
        $rows = [];
        foreach (Game::cases() as $game) {
            $competition = $this->competitions->get($edition, $game);
            $playersById = $this->views->indexById($this->players->listInCompetition($competition));
            foreach (GroupLetter::cases() as $letter) {
                foreach ($this->views->groupMatches($competition, $letter, $competition->positions($letter), $playersById) as $match) {
                    if (null !== $match->score) {
                        $rows[] = [$game->shortLabel(), 'Skupina '.$letter->value, 'Zápas '.$match->number, $match->home->label, $match->away->label, $match->score->home, $match->score->away, null];
                    }
                }
            }
            foreach (BracketType::cases() as $type) {
                $rows = [...$rows, ...$this->bracketRows($competition, $game, $type, $playersById)];
            }
        }

        return CsvWriter::write(['Soutěž', 'Fáze', 'Zápas', 'Domácí', 'Hosté', 'Skóre domácích', 'Skóre hostů', 'Vítěz prodloužení / penalt'], $rows);
    }

    /**
     * @param array<string, Player> $playersById
     *
     * @return list<list<string|int|null>>
     */
    private function bracketRows(Competition $competition, Game $game, BracketType $type, array $playersById): array
    {
        $rows = [];
        foreach ($this->views->bracket($competition, $type, $playersById)->matches as $match) {
            if (null === $match->home->score || null === $match->away->score) {
                continue;
            }
            $home = $match->home->player->nickname ?? $match->home->label;
            $away = $match->away->player->nickname ?? $match->away->label;
            $tieBreak = match (true) {
                $match->home->wonOnTieBreak => $home,
                $match->away->wonOnTieBreak => $away,
                default => null,
            };
            $rows[] = [$game->shortLabel(), $type->label(), $match->name, $home, $away, $match->home->score, $match->away->score, $tieBreak];
        }

        return $rows;
    }
}
