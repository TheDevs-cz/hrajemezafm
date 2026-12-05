<?php

declare(strict_types=1);

namespace App\Controller\Public\Sample;

/**
 * TEMPORARY sample data for the public templates, until the query services (src/Query) exist.
 *
 * Every array here has the shape documented at the top of the partial that renders it, with keys named after the
 * view DTO properties in docs/ARCHITECTURE.md, so the integration replaces this class with the real query service
 * without template changes. Remove this class after the integration.
 *
 * States (dev only, `?ukazka=`): `prihlasky` (default, before the draw), `losovani` (drawn, no results),
 * `vysledky` (all group results, groups closed, brackets partly played).
 * Registration box (dev only, `?prihlaska=`): `chyba`, `ok`, `zavreno`.
 */
final class SampleData
{
    public const string STATE_REGISTRATION = 'prihlasky';
    public const string STATE_DRAWN = 'losovani';
    public const string STATE_RESULTS = 'vysledky';

    /** Positions (1-based) per match, rounds of three. Same as App\Tournament\GroupSchedule. */
    private const array PAIRS = [[1, 6], [2, 5], [3, 4], [1, 5], [6, 4], [2, 3], [1, 4], [5, 3], [6, 2], [1, 3], [4, 2], [5, 6], [1, 2], [3, 6], [4, 5]];

    private const array LETTERS = ['A', 'B', 'C', 'D'];

    /** code, name, bg, fg, ac */
    private const array CATALOG = [
        'fifa' => [
            ['PSG', 'Paris Saint-Germain', '#004170', '#ffffff', '#da291c'], ['RMA', 'Real Madrid', '#ffffff', '#1c2c5b', '#febe10'],
            ['MCI', 'Manchester City', '#6cabdd', '#1c2c5b', '#1c2c5b'], ['FCB', 'Bayern Mnichov', '#dc052d', '#ffffff', '#0066b2'],
            ['BAR', 'FC Barcelona', '#004d98', '#ffffff', '#a50044'], ['ARS', 'Arsenal', '#ef0107', '#ffffff', '#063672'],
            ['LIV', 'Liverpool', '#c8102e', '#ffffff', '#00b2a9'], ['ATM', 'Atlético Madrid', '#cb3524', '#ffffff', '#272e61'],
            ['JUV', 'Juventus', '#000000', '#ffffff', '#ffffff'], ['MUN', 'Manchester United', '#da291c', '#ffffff', '#fbe122'],
            ['CHE', 'Chelsea', '#034694', '#ffffff', '#dba111'], ['NAP', 'SSC Neapol', '#12a0d7', '#ffffff', '#003c82'],
            ['BVB', 'Borussia Dortmund', '#fde100', '#000000', '#000000'], ['ROM', 'AS Řím', '#8e1f2f', '#f0bc42', '#f0bc42'],
            ['TOT', 'Tottenham Hotspur', '#ffffff', '#132257', '#132257'], ['AVL', 'Aston Villa', '#670e36', '#ffffff', '#95bfe5'],
            ['INT', 'Inter Milán', '#010e80', '#ffffff', '#000000'], ['B04', 'Bayer Leverkusen', '#e32221', '#ffffff', '#000000'],
            ['NEW', 'Newcastle United', '#241f20', '#ffffff', '#ffffff'], ['GAL', 'Galatasaray', '#a90432', '#fdb912', '#fdb912'],
            ['BEN', 'SL Benfica', '#e83030', '#ffffff', '#ffffff'], ['POR', 'FC Porto', '#00428c', '#ffffff', '#ffffff'],
            ['ACM', 'AC Milán', '#fb090b', '#000000', '#000000'], ['ATA', 'Atalanta', '#1e71b8', '#ffffff', '#000000'],
        ],
        'nhl' => [
            ['BOS', 'Boston Bruins', '#000000', '#fcb514', '#fcb514'], ['BUF', 'Buffalo Sabres', '#003087', '#ffffff', '#ffb81c'],
            ['DET', 'Detroit Red Wings', '#ce1126', '#ffffff', '#ffffff'], ['FLA', 'Florida Panthers', '#c8102e', '#ffffff', '#041e42'],
            ['MTL', 'Montreal Canadiens', '#af1e2d', '#ffffff', '#192168'], ['OTT', 'Ottawa Senators', '#c52032', '#ffffff', '#000000'],
            ['TBL', 'Tampa Bay Lightning', '#002868', '#ffffff', '#ffffff'], ['TOR', 'Toronto Maple Leafs', '#00205b', '#ffffff', '#ffffff'],
            ['CAR', 'Carolina Hurricanes', '#cc0000', '#ffffff', '#000000'], ['CBJ', 'Columbus Blue Jackets', '#002654', '#ffffff', '#ce1126'],
            ['NJD', 'New Jersey Devils', '#ce1126', '#ffffff', '#000000'], ['NYI', 'New York Islanders', '#00539b', '#ffffff', '#f47d30'],
            ['NYR', 'New York Rangers', '#0038a8', '#ffffff', '#ce1126'], ['PHI', 'Philadelphia Flyers', '#f74902', '#000000', '#000000'],
            ['PIT', 'Pittsburgh Penguins', '#000000', '#fcb514', '#fcb514'], ['WSH', 'Washington Capitals', '#041e42', '#ffffff', '#c8102e'],
            ['CHI', 'Chicago Blackhawks', '#cf0a2c', '#ffffff', '#000000'], ['COL', 'Colorado Avalanche', '#6f263d', '#ffffff', '#236192'],
            ['DAL', 'Dallas Stars', '#006847', '#ffffff', '#8f8f8c'], ['MIN', 'Minnesota Wild', '#154734', '#ffffff', '#a6192e'],
            ['NSH', 'Nashville Predators', '#ffb81c', '#041e42', '#041e42'], ['STL', 'St. Louis Blues', '#002f87', '#fcb514', '#fcb514'],
            ['UTA', 'Utah Mammoth', '#6cace4', '#010101', '#010101'], ['WPG', 'Winnipeg Jets', '#041e42', '#ffffff', '#ac162c'],
            ['ANA', 'Anaheim Ducks', '#f47a38', '#000000', '#b9975b'], ['CGY', 'Calgary Flames', '#c8102e', '#f1be48', '#f1be48'],
            ['EDM', 'Edmonton Oilers', '#041e42', '#ff4c00', '#ff4c00'], ['LAK', 'Los Angeles Kings', '#111111', '#a2aaad', '#a2aaad'],
            ['SJS', 'San Jose Sharks', '#006d75', '#ffffff', '#ea7200'], ['SEA', 'Seattle Kraken', '#001628', '#99d9d9', '#99d9d9'],
            ['VAN', 'Vancouver Canucks', '#00205b', '#ffffff', '#00843d'], ['VGK', 'Vegas Golden Knights', '#333f42', '#b4975a', '#b4975a'],
        ],
    ];

    private const array LOGO_FILES = ['nhl' => ['UTA' => 'images/teams/nhl-UTA.webp', 'SEA' => null]];

    private const array FEATURED = ['fifa' => ['PSG', 'RMA', 'MCI', 'FCB', 'BAR', 'ARS'], 'nhl' => ['BOS', 'PIT', 'COL', 'EDM', 'TOR', 'VGK']];

    /** Seeded players (A-team players of the organising clubs): team code, note. */
    private const array SEEDS = [
        'fifa' => [['RMA', 'A-tým Valcířů'], ['BAR', 'A-tým Rysů'], ['LIV', 'A-tým Valcířů'], ['BVB', 'A-tým Rysů']],
        'nhl' => [['CHI', 'A-tým Rysů'], ['BOS', 'A-tým Valcířů'], ['TOR', 'A-tým Rysů'], ['EDM', 'A-tým Valcířů']],
    ];

    private const array NICKS = [
        'Lipina_07', 'Valcir99', 'Rys_FM', 'Polarka88', 'Beskydak', 'Ondra_GG', 'KubaKopačka', 'MistekMaster', 'Frydecak', 'Lysa_Hora',
        'TomCat_CZ', 'Pivko10', 'Zlaty_Rys', 'Kanonýr22', 'SilentStriker', 'Ostravak', 'Dominator_FM', 'Kaktus', 'Šnek_rychlík',
        'Matyáš_11', 'NightOwl', 'Šampión', 'Vojta_PS5', 'Brankář_Ben',
    ];

    public function __construct(
        private readonly string $state = self::STATE_REGISTRATION,
    ) {
    }

    public static function fromQuery(?string $state): self
    {
        return new self(\in_array($state, [self::STATE_DRAWN, self::STATE_RESULTS], true) ? $state : self::STATE_REGISTRATION);
    }

    /**
     * @return array{freeCount: int, featured: list<array<string, mixed>>, sections: list<array{title: string, teams: list<array<string, mixed>>}>}
     */
    public function teams(string $game): array
    {
        $states = $this->teamStates($game);
        $teams = [];
        foreach (self::CATALOG[$game] as $row) {
            $teams[$row[0]] = $this->team($game, $row[0]) + ['state' => $states[$row[0]] ?? 'free'];
        }
        $list = array_values($teams);
        $sections = 'fifa' === $game
            ? [
                ['title' => '★★★★★  5 hvězdiček', 'teams' => \array_slice($list, 0, 8)],
                ['title' => '★★★★½  4,5 hvězdičky', 'teams' => \array_slice($list, 8, 16)],
            ]
            : [
                ['title' => 'ATLANTIC', 'teams' => \array_slice($list, 0, 8)],
                ['title' => 'METROPOLITAN', 'teams' => \array_slice($list, 8, 8)],
                ['title' => 'CENTRAL', 'teams' => \array_slice($list, 16, 8)],
                ['title' => 'PACIFIC', 'teams' => \array_slice($list, 24, 8)],
            ];

        return [
            'freeCount' => \count(array_filter($list, static fn (array $t): bool => 'free' === $t['state'])),
            'featured' => array_map(fn (string $code): array => $this->team($game, $code), self::FEATURED[$game]),
            'sections' => $sections,
        ];
    }

    /**
     * @return array{fifa: list<array{code: string, name: string}>, nhl: list<array{code: string, name: string}>}
     */
    public function freeTeams(): array
    {
        $free = [];
        foreach (['fifa', 'nhl'] as $game) {
            $states = $this->teamStates($game);
            $free[$game] = [];
            foreach (self::CATALOG[$game] as $row) {
                if (!isset($states[$row[0]])) {
                    $free[$game][] = ['code' => $row[0], 'name' => $row[1]];
                }
            }
        }

        return $free;
    }

    /**
     * @return list<array{letter: string, rows: list<array<string, mixed>>}>
     */
    public function groups(string $game): array
    {
        return array_map(fn (string $letter): array => ['letter' => $letter, 'rows' => $this->standings($game, $letter)], self::LETTERS);
    }

    /**
     * @return array{letter: string, drawn: bool, rows: list<array<string, mixed>>, matches: list<array<string, mixed>>}
     */
    public function groupDetail(string $game, string $letter): array
    {
        $slots = $this->slots($game)[$letter];
        $results = $this->groupResults($game, $letter);
        $matches = [];
        foreach (self::PAIRS as $i => [$home, $away]) {
            $number = $i + 1;
            $matches[] = [
                'number' => $number,
                'round' => intdiv($i, 3) + 1,
                'home' => ['label' => $slots[$home]['nickname'] ?? 'Hráč '.$letter.$home],
                'away' => ['label' => $slots[$away]['nickname'] ?? 'Hráč '.$letter.$away],
                'result' => $results[$number] ?? null,
            ];
        }

        return [
            'letter' => $letter,
            'drawn' => self::STATE_REGISTRATION !== $this->state,
            'rows' => $this->standings($game, $letter),
            'matches' => $matches,
        ];
    }

    /**
     * @return array{main: array{matches: array<string, array<string, mixed>>}, losers: array{matches: array<string, array<string, mixed>>}}
     */
    public function brackets(string $game): array
    {
        return ['main' => $this->bracket($game, 'main'), 'losers' => $this->bracket($game, 'losers')];
    }

    /**
     * @return array{title: array{name: string, url: string, logo: string|null}|null, partners: list<array{name: string, url: string, logo: string|null}>}
     */
    public function partners(): array
    {
        if (self::STATE_RESULTS !== $this->state) {
            return ['title' => null, 'partners' => []];
        }

        return [
            'title' => ['name' => 'Pivovar Radegast', 'url' => 'https://example.com/', 'logo' => null],
            'partners' => [
                ['name' => 'Statutární město Frýdek-Místek', 'url' => 'https://example.com/', 'logo' => null],
                ['name' => 'Herní klub Beskydy', 'url' => '#', 'logo' => null],
                ['name' => 'Pekárna U Ostravice', 'url' => 'https://example.com/', 'logo' => null],
            ],
        ];
    }

    /**
     * @return array{code: string, name: string, logo: string|null, bg: string, fg: string, ac: string}
     */
    private function team(string $game, string $code): array
    {
        foreach (self::CATALOG[$game] as [$c, $name, $bg, $fg, $ac]) {
            if ($c === $code) {
                $logo = \array_key_exists($code, self::LOGO_FILES[$game] ?? []) ? self::LOGO_FILES[$game][$code] : \sprintf('images/teams/%s-%s.png', $game, $code);

                return ['code' => $code, 'name' => $name, 'logo' => $logo, 'bg' => $bg, 'fg' => $fg, 'ac' => $ac];
            }
        }

        throw new \InvalidArgumentException($code);
    }

    /**
     * Custom („Jiný tým“) team without an uploaded logo: code = first 3 letters, fixed badge colours.
     *
     * @return array{code: string, name: string, logo: null, bg: string, fg: string, ac: string}
     */
    private function customTeam(string $name): array
    {
        $code = mb_strtoupper(mb_substr((string) preg_replace('/[^\p{L}]/u', '', $name), 0, 3));

        return ['code' => $code, 'name' => $name, 'logo' => null, 'bg' => '#2b3550', 'fg' => '#ffffff', 'ac' => '#8a96b5'];
    }

    /**
     * @return array<string, 'reserved'|'paid'> team code => state, only taken teams
     */
    private function teamStates(string $game): array
    {
        $states = [];
        foreach ($this->players($game) as $i => $player) {
            if (null !== $player['teamCode']) {
                $states[$player['teamCode']] = (self::STATE_REGISTRATION === $this->state && $i >= 4) || 7 === $i % 9 ? 'reserved' : 'paid';
            }
        }

        return $states;
    }

    /**
     * Registered players in registration order: 4 seeds, then the others. Before the draw only a few have registered.
     *
     * @return list<array{nickname: string, note: string|null, teamCode: string|null, team: array<string, mixed>}>
     */
    private function players(string $game): array
    {
        $players = [];
        foreach (self::SEEDS[$game] as $k => [$code, $note]) {
            $players[] = ['nickname' => ['fifa' => ['Kapitán_V', 'RysíTlapa', 'Valcíř_10', 'Rys_Brankář'], 'nhl' => ['HokejRys', 'Valcíř_77', 'Rysí_Hokejka', 'Puk_Valcíř']][$game][$k], 'note' => $note, 'teamCode' => $code, 'team' => $this->team($game, $code)];
        }

        $seedCodes = array_column(self::SEEDS[$game], 0);
        $others = array_values(array_filter(array_column(self::CATALOG[$game], 0), static fn (string $c): bool => !\in_array($c, $seedCodes, true) && 'SEA' !== $c));
        $count = self::STATE_REGISTRATION === $this->state ? 3 : 20;
        $offset = 'fifa' === $game ? 0 : 7;
        for ($i = 0; $i < $count; ++$i) {
            $nickname = self::NICKS[($i + $offset) % \count(self::NICKS)];
            if ('fifa' === $game && 5 === $i) {
                $players[] = ['nickname' => $nickname, 'note' => null, 'teamCode' => null, 'team' => $this->customTeam('SK Slavia Praha')];
                continue;
            }
            $code = $others[($i * 5 + 3) % \count($others)];
            if ('nhl' === $game && 19 === $i) {
                $code = 'SEA'; // the only catalog team without a logo (shield badge)
            }
            while (\in_array($code, array_column($players, 'teamCode'), true)) {
                $code = $others[(array_search($code, $others, true) + 1) % \count($others)];
            }
            $players[] = ['nickname' => $nickname, 'note' => 0 === $i % 6 ? 'B-tým Rysů' : null, 'teamCode' => $code, 'team' => $this->team($game, $code)];
        }

        return $players;
    }

    /**
     * @return array<string, array<int, array<string, mixed>|null>> letter => position (1..6) => player or null
     */
    private function slots(string $game): array
    {
        $players = $this->players($game);
        $slots = [];
        foreach (self::LETTERS as $g => $letter) {
            $slots[$letter] = array_fill(1, 6, null);
            $slots[$letter][1] = $players[$g];
            if (self::STATE_REGISTRATION !== $this->state) {
                for ($p = 2; $p <= 6; ++$p) {
                    $slots[$letter][$p] = $players[4 + $g * 5 + $p - 2];
                }
            }
        }

        return $slots;
    }

    /**
     * @return array<int, array{home: int, away: int}> match number => score
     */
    private function groupResults(string $game, string $letter): array
    {
        if (self::STATE_REGISTRATION === $this->state) {
            return [];
        }
        $results = [];
        $count = self::STATE_RESULTS === $this->state ? 15 : 0;
        for ($n = 1; $n <= $count; ++$n) {
            $hash = crc32($game.$letter.$n);
            $results[$n] = ['home' => $hash % 5, 'away' => intdiv($hash, 7) % 4];
        }

        return $results;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function standings(string $game, string $letter): array
    {
        /** @var array<int, array{played: int, won: int, drawn: int, lost: int, goalsFor: int, goalsAgainst: int, points: int}> $stats */
        $stats = array_fill(1, 6, ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'goalsFor' => 0, 'goalsAgainst' => 0, 'points' => 0]);
        foreach ($this->groupResults($game, $letter) as $number => $score) {
            [$h, $a] = self::PAIRS[$number - 1];
            foreach ([[$h, $score['home'], $score['away']], [$a, $score['away'], $score['home']]] as [$pos, $for, $against]) {
                $row = $stats[$pos];
                ++$row['played'];
                $row['goalsFor'] += $for;
                $row['goalsAgainst'] += $against;
                if ($for > $against) {
                    ++$row['won'];
                    $row['points'] += 3;
                } elseif ($for === $against) {
                    ++$row['drawn'];
                    ++$row['points'];
                } else {
                    ++$row['lost'];
                }
                $stats[$pos] = $row;
            }
        }

        $rows = [];
        foreach ($this->slots($game)[$letter] as $position => $player) {
            $rows[] = ['rank' => 0, 'position' => $position, 'player' => null === $player ? null : ['nickname' => $player['nickname'], 'note' => $player['note'], 'team' => $player['team']]] + $stats[$position];
        }
        usort($rows, static fn (array $x, array $y): int => [$y['points'], $y['goalsFor'] - $y['goalsAgainst'], $y['goalsFor'], $x['position']]
            <=> [$x['points'], $x['goalsFor'] - $x['goalsAgainst'], $x['goalsFor'], $y['position']]);
        foreach ($rows as $i => $row) {
            $rows[$i]['rank'] = $i + 1;
        }

        return $rows;
    }

    /**
     * @return array{matches: array<string, array<string, mixed>>}
     */
    private function bracket(string $game, string $type): array
    {
        $offset = 'losers' === $type ? 2 : 0;
        $closed = self::STATE_RESULTS === $this->state;
        $ranking = [];
        foreach (self::LETTERS as $letter) {
            $ranking[$letter] = array_map(static fn (array $row): ?string => $row['player']['nickname'] ?? null, $this->standings($game, $letter));
        }
        $seed = static fn (string $letter, int $rank): array => ['label' => $closed ? $ranking[$letter][$rank - 1] : $rank.'. místo ('.$letter.')'];

        $results = !$closed ? [] : ('main' === $type
            ? ['q1' => [2, 1, null], 'q2' => [2, 2, 'home'], 'q3' => [0, 3, null], 'q4' => [1, 1, 'away'], 's1' => [3, 2, null]]
            : ['q1' => [1, 0, null], 'q2' => [4, 2, null], 'q3' => [2, 2, 'away']]);

        $matches = [];
        /** @var array<string, array{label: string|null}> $winner */
        $winner = [];
        /** @var array<string, array{label: string|null}> $loser */
        $loser = [];
        $make = static function (string $key, array $home, array $away) use (&$matches, &$winner, &$loser, $results): void {
            $result = isset($results[$key]) ? ['home' => $results[$key][0], 'away' => $results[$key][1], 'tieWinner' => $results[$key][2]] : null;
            $matches[$key] = ['key' => $key, 'home' => $home, 'away' => $away, 'result' => $result];
            if (null !== $result) {
                $homeWins = $result['home'] > $result['away'] || ($result['home'] === $result['away'] && 'home' === $result['tieWinner']);
                $winner[$key] = $homeWins ? $home : $away;
                $loser[$key] = $homeWins ? $away : $home;
            }
        };
        $make('q1', $seed('A', 1 + $offset), $seed('B', 2 + $offset));
        $make('q2', $seed('C', 1 + $offset), $seed('D', 2 + $offset));
        $make('q3', $seed('B', 1 + $offset), $seed('A', 2 + $offset));
        $make('q4', $seed('D', 1 + $offset), $seed('C', 2 + $offset));
        $make('s1', $winner['q1'] ?? ['label' => 'Vítěz ČF 1'], $winner['q2'] ?? ['label' => 'Vítěz ČF 2']);
        $make('s2', $winner['q3'] ?? ['label' => 'Vítěz ČF 3'], $winner['q4'] ?? ['label' => 'Vítěz ČF 4']);
        $make('f', $winner['s1'] ?? ['label' => 'Vítěz SF 1'], $winner['s2'] ?? ['label' => 'Vítěz SF 2']);
        $make('t', $loser['s1'] ?? ['label' => 'Poražený SF 1'], $loser['s2'] ?? ['label' => 'Poražený SF 2']);

        return ['matches' => $matches];
    }
}
