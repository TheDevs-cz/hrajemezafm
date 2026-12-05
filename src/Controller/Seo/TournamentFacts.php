<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use App\Entity\Competition;
use App\Query\View\EditionInfo;
use App\Tournament\Game;

/**
 * The tournament facts shown as plain text on the site and repeated in structured data and /llms.txt, so the
 * landing page, the rules page, JSON-LD and llms.txt can never drift apart. Every text comes from the design brief
 * (§2.7 programme, §4 rules) or the club's spec; edition values (date, venue, fee) come from the database.
 */
final readonly class TournamentFacts
{
    public const string TIMEZONE = 'Europe/Prague';
    /** Where the organisers are; the venue itself is decided later (edition.venue). */
    public const string CITY = 'Frýdek-Místek';
    public const string VENUE_PENDING = 'Místo turnaje bude upřesněno podle projeveného zájmu.';

    /** Programme of the day (brief §2.7). The first and the last time are the event's start and end in JSON-LD. */
    private const array PROGRAMME = [
        ['time' => '9:00', 'title' => 'registrace', 'note' => 'prezence a focení hráčů'],
        ['time' => '9:30', 'title' => 'zahájení', 'note' => 'představení skupin'],
        ['time' => '9:45', 'title' => 'skupiny', 'note' => '6 hráčů, každý s každým'],
        ['time' => '14:45', 'title' => 'exhibice', 'note' => 'Valcíři vs Rysi na plátně'],
        ['time' => '15:15', 'title' => 'play-off', 'note' => 'hlavní pavouk i pavouk poražených'],
        ['time' => '17:00', 'title' => 'finále', 'note' => 'FIFA i NHL na plátně'],
        ['time' => '17:45', 'title' => 'vyhlášení', 'note' => 'ceny a společné foto'],
    ];

    /**
     * @return list<array{time: string, title: string, note: string}>
     */
    public function programme(): array
    {
        return self::PROGRAMME;
    }

    /**
     * The 11 rules (brief §4); rules 4–6 differ per game.
     *
     * @return list<array{title: string, text: string}>
     */
    public function rules(Game $game): array
    {
        $fifa = Game::Fifa === $game;

        return [
            ['title' => 'Formát', 'text' => 'Čtyři skupiny po šesti hráčích, každý s každým. První dva postupují do hlavního pavouka, třetí a čtvrtý do pavouka poražených, pátý a šestý končí. V pavoucích se hraje na jeden zápas.'],
            ['title' => 'Jen jedna hra', 'text' => 'Přihlásit se můžeš pouze do jedné soutěže: buď do FIFA Cupu (FC), nebo do NHL Cupu. Obě běží současně.'],
            ['title' => 'Body a pořadí', 'text' => '3 body za výhru, 1 za remízu. Při rovnosti rozhoduje rozdíl skóre, pak vzájemný zápas, pak víc vstřelených gólů.'],
            ['title' => 'Nastavení zápasu', 'text' => $fifa
                ? 'Rychlý zápas (Kick-off), poločas 6 minut, aktuální soupisky, bez Ultimate Team. Ostatní nastavení výchozí.'
                : 'Rychlý zápas (Play Now), třetiny 4 minuty, aktuální soupisky. Ostatní nastavení výchozí.'],
            ['title' => 'Remíza v play-off', 'text' => $fifa
                ? 'Prodloužení a při dalším nerozhodném stavu penalty.'
                : 'Prodloužení a při dalším nerozhodném stavu samostatné nájezdy.'],
            ['title' => $fifa ? 'Klub' : 'Tým', 'text' => ($fifa ? 'Klub' : 'Tým').' si vybíráš při registraci a během turnaje ho neměníš. Každý může hrát jen jeden hráč.'],
            ['title' => 'Ovladač', 'text' => 'Herní stanice mají ovladače připravené. Můžeš si přinést i vlastní DualSense pro PS5.'],
            ['title' => 'Dochvilnost', 'text' => 'Kdo nenastoupí do 10 minut od plánovaného začátku zápasu, prohrává kontumačně 0:3.'],
            ['title' => 'Technické potíže', 'text' => 'Pauza je povolená jen při odpojení ovladače nebo jiné technické chybě. O dohrání nebo opakování zápasu rozhodne rozhodčí.'],
            ['title' => 'Fair play', 'text' => 'Respekt k soupeři i pořadatelům. Urážky a nesportovní chování můžou vést k vyloučení z turnaje.'],
            ['title' => 'Rozhodčí', 'text' => 'Sporné situace řeší hlavní rozhodčí turnaje. Jeho rozhodnutí je konečné.'],
        ];
    }

    /**
     * The FAQ on the landing page and in FAQPage JSON-LD (same plain text in both). `link` is an optional route
     * shown after the answer on the page only.
     *
     * @return list<array{question: string, answer: string, link: array{route: string, label: string}|null}>
     */
    public function faq(EditionInfo $edition): array
    {
        $capacity = Competition::MAX_PLAYERS;
        $first = self::PROGRAMME[0];
        $last = self::PROGRAMME[array_key_last(self::PROGRAMME)];

        return [
            [
                'question' => 'Kolik stojí startovné?',
                'answer' => sprintf('Startovné je %d Kč a je v něm i vstupenka na akci. Po odeslání přihlášky máš tým v rezervaci, oficiálně tě zapíšeme po zaplacení.', $edition->entryFeeCzk),
                'link' => null,
            ],
            [
                'question' => 'Kdy a kde se hraje?',
                'answer' => sprintf(
                    '%s se hraje v %s. Začínáme v %s prezencí hráčů, vyhlášení výsledků je v %s. %s Při velkém zájmu hrajeme dva dny: v sobotu skupiny, v neděli play-off, exhibice a finále.',
                    $edition->name,
                    $this->eventDateLocative($edition),
                    $first['time'],
                    $last['time'],
                    $this->venueSentence($edition),
                ),
                'link' => null,
            ],
            [
                'question' => 'Kolik hráčů se může přihlásit?',
                'answer' => sprintf('V každé soutěži je %d míst, dohromady %d hráčů. Hraje se ve čtyřech skupinách po šesti, každý s každým. První dva postupují do hlavního pavouka, třetí a čtvrtý do pavouka poražených.', $capacity, 2 * $capacity),
                'link' => null,
            ],
            [
                'question' => 'Můžu hrát FIFA i NHL?',
                'answer' => 'Ne. Přihlásit se můžeš jen do jedné soutěže: buď do FIFA Cupu (FC), nebo do NHL Cupu. Obě běží současně.',
                'link' => null,
            ],
            [
                'question' => 'Co když mi ještě není 18?',
                'answer' => 'Hráči mladší 18 let se můžou přihlásit se souhlasem rodiče. V přihlášce zaškrtni, že souhlas máš, a vzor souhlasu si vytiskni.',
                'link' => ['route' => 'parental_consent', 'label' => 'Vzor souhlasu zákonného zástupce'],
            ],
            [
                'question' => 'Na jaké konzoli se hraje?',
                'answer' => 'Na PlayStation 5. FIFA Cup se hraje v EA SPORTS FC, NHL Cup v NHL. Herní stanice mají ovladače připravené, můžeš si přinést i vlastní DualSense.',
                'link' => null,
            ],
            [
                'question' => 'Jak se platí?',
                'answer' => 'Po přihlášení ti pošleme e-mail s pokyny k platbě. Až platbu potvrdíme, je tým oficiálně tvůj.',
                'link' => null,
            ],
        ];
    }

    /**
     * „sobota 16. 1. 2027“.
     */
    public function eventDate(EditionInfo $edition): string
    {
        return $this->formatDate($edition, 'EEEE d. M. y');
    }

    public function startsAt(EditionInfo $edition): \DateTimeImmutable
    {
        return $this->at($edition, self::PROGRAMME[0]['time']);
    }

    public function endsAt(EditionInfo $edition): \DateTimeImmutable
    {
        return $this->at($edition, self::PROGRAMME[array_key_last(self::PROGRAMME)]['time']);
    }

    /**
     * The venue set by the organisers, or null while it is not decided.
     */
    public function venue(EditionInfo $edition): ?string
    {
        $venue = trim((string) $edition->venue);

        return '' === $venue ? null : $venue;
    }

    public function venueSentence(EditionInfo $edition): string
    {
        $venue = $this->venue($edition);

        return null === $venue ? self::VENUE_PENDING : sprintf('Místo konání: %s.', $venue);
    }

    /**
     * „sobotu 16. 1. 2027“ (after „v“). Czech weekdays in the accusative only differ for the feminine ones.
     */
    private function eventDateLocative(EditionInfo $edition): string
    {
        $date = $this->eventDate($edition);

        return strtr($date, ['sobota' => 'sobotu', 'neděle' => 'neděli', 'středa' => 'středu']);
    }

    private function formatDate(EditionInfo $edition, string $pattern): string
    {
        $formatter = new \IntlDateFormatter('cs', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, self::TIMEZONE, null, $pattern);

        return (string) $formatter->format($this->at($edition, '12:00'));
    }

    private function at(EditionInfo $edition, string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($edition->eventDate->format('Y-m-d').' '.$time, new \DateTimeZone(self::TIMEZONE));
    }
}
