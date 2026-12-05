<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use App\Entity\Competition;
use App\Query\View\EditionInfo;
use App\Tournament\Game;
use Symfony\Component\Asset\Packages;

/**
 * schema.org JSON-LD. The landing page gets a graph of WebSite, the two organising clubs, the SportsEvent with its
 * two competitions as subEvents and the FAQPage; subpages get a BreadcrumbList. Every edition value (date, venue,
 * fee, registration state, free places) comes from the database. Only facts from the brief or the spec, nothing
 * guessed (no club URLs, street address or payment method).
 */
final readonly class StructuredData
{
    public const string SITE_NAME = 'Stovky × Polárka eCup';
    public const string OG_IMAGE = 'images/og/og-image.jpg';

    private const string IN_STOCK = 'https://schema.org/InStock';
    private const string SOLD_OUT = 'https://schema.org/SoldOut';

    public function __construct(
        private SiteUrl $siteUrl,
        private TournamentFacts $facts,
        private Packages $packages,
    ) {
    }

    /**
     * @param array<value-of<Game>, int>                                                                    $playerCounts registered players per game
     * @param list<array{question: string, answer: string, link: array{route: string, label: string}|null}> $faq
     */
    public function landingPage(EditionInfo $edition, array $playerCounts, array $faq): string
    {
        $home = $this->siteUrl->route('homepage');
        $image = $this->imageUrl();
        $organisers = [['@id' => $home.'#fotbal-fm'], ['@id' => $home.'#hc-frydek-mistek']];
        $event = $home.'#turnaj';
        $location = $this->location($edition);
        $startsAt = $this->facts->startsAt($edition)->format(\DATE_ATOM);
        $endsAt = $this->facts->endsAt($edition)->format(\DATE_ATOM);
        $offerUrl = $home.'#prihlaska';

        $subEvents = [];
        $anyAvailable = false;
        $remainingTotal = 0;
        foreach (Game::cases() as $game) {
            $remaining = max(0, Competition::MAX_PLAYERS - ($playerCounts[$game->value] ?? 0));
            $available = $edition->registrationOpen && $remaining > 0;
            $anyAvailable = $anyAvailable || $available;
            $remainingTotal += $remaining;
            $subEvents[] = [
                '@type' => 'SportsEvent',
                '@id' => $home.'#'.$game->value,
                'name' => Game::Fifa === $game ? 'FIFA Cup (EA SPORTS FC)' : 'NHL Cup',
                'description' => Game::Fifa === $game
                    ? 'Turnaj v EA SPORTS FC na PS5 pro 24 hráčů: 4 skupiny po 6, každý s každým, pak hlavní pavouk a pavouk poražených.'
                    : 'Turnaj v NHL na PS5 pro 24 hráčů: 4 skupiny po 6, každý s každým, pak hlavní pavouk a pavouk poražených.',
                'sport' => 'eSports',
                'startDate' => $startsAt,
                'endDate' => $endsAt,
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => $location,
                'organizer' => $organisers,
                'superEvent' => ['@id' => $event],
                'maximumAttendeeCapacity' => Competition::MAX_PLAYERS,
                'remainingAttendeeCapacity' => $remaining,
                'offers' => $this->offer($edition, $available, $offerUrl),
            ];
        }

        $graph = [
            [
                '@type' => 'WebSite',
                '@id' => $home.'#web',
                'url' => $home,
                'name' => self::SITE_NAME,
                'inLanguage' => 'cs',
                'publisher' => $organisers,
            ],
            $this->organisation($home.'#fotbal-fm', 'Fotbal FM', 'FK Frýdek-Místek', 'fotbal'),
            $this->organisation($home.'#hc-frydek-mistek', 'HC Frýdek-Místek', null, 'lední hokej'),
            [
                '@type' => 'SportsEvent',
                '@id' => $event,
                'name' => sprintf('%s · %s', self::SITE_NAME, $edition->name),
                'description' => sprintf(
                    'Turnaj v EA SPORTS FC (FIFA Cup) a NHL (NHL Cup) na PS5, %s. 24 hráčů v každé soutěži, startovné %d Kč včetně vstupenky. Pořádají Fotbal FM a HC Frýdek-Místek.',
                    $this->facts->eventDate($edition),
                    $edition->entryFeeCzk,
                ),
                'url' => $home,
                'image' => [$image],
                'sport' => 'eSports',
                'inLanguage' => 'cs',
                'startDate' => $startsAt,
                'endDate' => $endsAt,
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => $location,
                'organizer' => $organisers,
                'isAccessibleForFree' => false,
                'maximumAttendeeCapacity' => 2 * Competition::MAX_PLAYERS,
                'remainingAttendeeCapacity' => $remainingTotal,
                'offers' => $this->offer($edition, $anyAvailable, $offerUrl),
                'subEvent' => $subEvents,
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $home.'#otazky',
                'inLanguage' => 'cs',
                'mainEntity' => array_map(static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $faq),
            ],
        ];

        return $this->encode(['@context' => 'https://schema.org', '@graph' => $graph]);
    }

    /**
     * BreadcrumbList „Stovky × Polárka eCup › {name}“ for a subpage.
     *
     * @param list<array{name: string, url: string}> $trail absolute URLs after the landing page
     */
    public function breadcrumbs(array $trail): string
    {
        $items = [['name' => self::SITE_NAME, 'url' => $this->siteUrl->route('homepage')], ...$trail];
        $list = [];
        foreach ($items as $index => $item) {
            $list[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url']];
        }

        return $this->encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list]);
    }

    public function imageUrl(): string
    {
        return $this->siteUrl->path($this->packages->getUrl(self::OG_IMAGE));
    }

    /**
     * @return array<string, mixed>
     */
    private function location(EditionInfo $edition): array
    {
        return [
            '@type' => 'Place',
            'name' => $this->facts->venue($edition) ?? TournamentFacts::CITY,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => TournamentFacts::CITY,
                'addressRegion' => 'Moravskoslezský kraj',
                'addressCountry' => 'CZ',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function offer(EditionInfo $edition, bool $available, string $url): array
    {
        return [
            '@type' => 'Offer',
            'name' => 'Startovné včetně vstupenky',
            'price' => (string) $edition->entryFeeCzk,
            'priceCurrency' => 'CZK',
            'availability' => $available ? self::IN_STOCK : self::SOLD_OUT,
            'url' => $url,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function organisation(string $id, string $name, ?string $alternateName, string $sport): array
    {
        return array_filter([
            '@type' => 'SportsOrganization',
            '@id' => $id,
            'name' => $name,
            'alternateName' => $alternateName,
            'sport' => $sport,
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => TournamentFacts::CITY, 'addressCountry' => 'CZ'],
        ], static fn (mixed $value): bool => null !== $value);
    }

    /**
     * Safe inside <script>: „<“, „>“ and „&“ are escaped, so an admin-entered venue cannot close the tag.
     *
     * @param array<string, mixed> $data
     */
    private function encode(array $data): string
    {
        return json_encode($data, \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
    }
}
