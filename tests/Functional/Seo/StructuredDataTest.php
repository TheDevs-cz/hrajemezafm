<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Query\PublicTournamentQuery;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * schema.org JSON-LD: parsed like a validator would, required properties present, values from the edition.
 */
final class StructuredDataTest extends SeoWebTestCase
{
    private const string IN_STOCK = 'https://schema.org/InStock';
    private const string SOLD_OUT = 'https://schema.org/SoldOut';

    public function testLandingPageDescribesTheEvent(): void
    {
        $crawler = $this->client->request('GET', '/');
        $date = $this->service(PublicTournamentQuery::class)->edition()->eventDate->format('Y-m-d');
        $offset = new \DateTimeImmutable($date.' 09:00', new \DateTimeZone('Europe/Prague'))->format('P');

        $event = $this->node($crawler, 'SportsEvent');
        self::assertHasKeys($event, ['@id', 'name', 'description', 'url', 'image', 'startDate', 'endDate', 'eventStatus', 'eventAttendanceMode', 'location', 'organizer', 'offers', 'sport', 'subEvent']);
        self::assertSame($date.'T09:00:00'.$offset, $event['startDate']);
        self::assertSame($date.'T17:45:00'.$offset, $event['endDate']);
        self::assertSame('9:00', $crawler->filter('.timeline__time')->first()->text(), 'Start time = first programme item.');
        self::assertSame('17:45', $crawler->filter('.timeline__time')->last()->text(), 'End time = last programme item.');
        self::assertSame('https://schema.org/EventScheduled', $event['eventStatus']);
        self::assertSame('https://schema.org/OfflineEventAttendanceMode', $event['eventAttendanceMode']);
        self::assertSame('eSports', $event['sport']);
        self::assertSame(self::base().'/', $event['url']);
        self::assertIsArray($event['image']);
        self::assertStringStartsWith(self::base().'/assets/images/og/', $event['image'][0]);

        $location = $event['location'];
        self::assertIsArray($location);
        self::assertSame('Place', $location['@type']);
        self::assertSame('Frýdek-Místek', $location['name'], 'No venue yet: the city.');
        self::assertSame(['@type' => 'PostalAddress', 'addressLocality' => 'Frýdek-Místek', 'addressRegion' => 'Moravskoslezský kraj', 'addressCountry' => 'CZ'], $location['address']);

        $offer = $event['offers'];
        self::assertIsArray($offer);
        self::assertHasKeys($offer, ['price', 'priceCurrency', 'availability', 'url']);
        self::assertSame('350', $offer['price']);
        self::assertSame('CZK', $offer['priceCurrency']);
        self::assertSame(self::IN_STOCK, $offer['availability']);
        self::assertSame(self::base().'/#prihlaska', $offer['url']);

        $organisations = [];
        foreach ($this->nodes($crawler, 'SportsOrganization') as $organisation) {
            self::assertHasKeys($organisation, ['@id', 'name']);
            $organisations[$organisation['@id']] = $organisation['name'];
        }
        self::assertSame(['Fotbal FM', 'HC Frýdek-Místek'], array_values($organisations));
        self::assertIsArray($event['organizer']);
        self::assertSame(array_keys($organisations), array_column($event['organizer'], '@id'), 'Organisers reference the organisation nodes.');

        $website = $this->node($crawler, 'WebSite');
        self::assertHasKeys($website, ['@id', 'url', 'name', 'inLanguage']);
        self::assertSame('cs', $website['inLanguage']);

        $competitions = $this->competitions($crawler);
        self::assertSame(['FIFA Cup (EA SPORTS FC)', 'NHL Cup'], array_column($competitions, 'name'));
        foreach ($competitions as $competition) {
            self::assertHasKeys($competition, ['name', 'startDate', 'endDate', 'location', 'offers', 'maximumAttendeeCapacity']);
            self::assertSame(24, $competition['maximumAttendeeCapacity']);
            self::assertSame(24, $competition['remainingAttendeeCapacity']);
            self::assertSame(['@id' => $event['@id']], $competition['superEvent']);
        }
    }

    public function testClosedRegistrationIsSoldOut(): void
    {
        $this->dispatch(new SetRegistrationOpenCommand(false));

        $crawler = $this->client->request('GET', '/');

        self::assertSame(self::SOLD_OUT, $this->availability($this->node($crawler, 'SportsEvent')));
        foreach ($this->competitions($crawler) as $competition) {
            self::assertSame(self::SOLD_OUT, $this->availability($competition));
        }
    }

    public function testAFullCompetitionIsSoldOutTheOtherStaysOpen(): void
    {
        $this->demo()->fillPlayers(Game::Fifa);
        $this->register(Game::Nhl);

        foreach (['/', '/?hra=nhl'] as $url) {
            $crawler = $this->client->request('GET', $url);
            [$fifa, $nhl] = $this->competitions($crawler);

            self::assertSame(self::SOLD_OUT, $this->availability($fifa), $url);
            self::assertSame(0, $fifa['remainingAttendeeCapacity']);
            self::assertSame(self::IN_STOCK, $this->availability($nhl), $url);
            self::assertSame(23, $nhl['remainingAttendeeCapacity']);
            $event = $this->node($crawler, 'SportsEvent');
            self::assertSame(self::IN_STOCK, $this->availability($event));
            self::assertSame(23, $event['remainingAttendeeCapacity']);
        }
    }

    public function testVenueAndFeeComeFromTheEdition(): void
    {
        $venue = 'Hala </script><script>alert(1)</script> & spol.';
        $this->connection()->executeStatement('UPDATE edition SET venue = ?, entry_fee_czk = 400 WHERE is_active', [$venue]);

        $crawler = $this->client->request('GET', '/');
        $html = (string) $this->client->getResponse()->getContent();

        self::assertStringNotContainsString('<script>alert(1)', $html, 'The venue cannot break out of the JSON-LD script.');
        $event = $this->node($crawler, 'SportsEvent');
        self::assertIsArray($event['location']);
        self::assertSame($venue, $event['location']['name']);
        self::assertIsArray($event['offers']);
        self::assertSame('400', $event['offers']['price']);
        $answers = $this->faqAnswers($crawler);
        self::assertStringContainsString('400 Kč', $answers['Kolik stojí startovné?']);
        self::assertStringContainsString('Místo konání: '.$venue.'.', $answers['Kdy a kde se hraje?']);
    }

    public function testFaqStructuredDataMatchesTheVisibleSection(): void
    {
        $crawler = $this->client->request('GET', '/');

        $faq = $this->node($crawler, 'FAQPage');
        self::assertIsArray($faq['mainEntity']);
        $visible = $crawler->filter('#otazky .faq__item');
        self::assertCount(\count($faq['mainEntity']), $visible);
        self::assertGreaterThanOrEqual(5, $visible->count());
        self::assertLessThanOrEqual(7, $visible->count());
        foreach ($faq['mainEntity'] as $index => $question) {
            self::assertIsArray($question);
            self::assertSame('Question', $question['@type']);
            self::assertIsArray($question['acceptedAnswer']);
            self::assertSame('Answer', $question['acceptedAnswer']['@type']);
            $item = $visible->eq($index);
            self::assertSame($question['name'], $item->filter('h3')->text());
            $answer = $question['acceptedAnswer']['text'];
            self::assertIsString($answer);
            self::assertNotSame('', $answer);
            self::assertStringStartsWith($answer, $item->filter('p')->text());
        }

        // Before the partners, after the registration form.
        $sections = $crawler->filter('main > section')->each(static fn (Crawler $section): string => (string) $section->attr('id'));
        self::assertSame(['prihlaska', 'otazky', 'partneri'], \array_slice($sections, -3));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function subpages(): iterable
    {
        yield 'group' => ['/skupina/b?hra=nhl', 'Skupina B'];
        yield 'rules' => ['/pravidla', 'Pravidla'];
        yield 'prizes' => ['/o-co-se-hraje', 'O co se hraje'];
        yield 'privacy' => ['/ochrana-osobnich-udaju', 'Ochrana osobních údajů'];
    }

    #[DataProvider('subpages')]
    public function testSubpagesHaveBreadcrumbs(string $url, string $name): void
    {
        $crawler = $this->client->request('GET', $url);

        $breadcrumbs = $this->node($crawler, 'BreadcrumbList');
        self::assertSame([
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Stovky × Polárka eCup', 'item' => self::base().'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => $this->canonical($crawler)],
        ], $breadcrumbs['itemListElement']);
        self::assertCount(0, $this->nodes($crawler, 'SportsEvent'));
    }

    /**
     * @return list<array<string, mixed>> FIFA, NHL
     */
    private function competitions(Crawler $crawler): array
    {
        $subEvents = $this->node($crawler, 'SportsEvent')['subEvent'];
        self::assertIsArray($subEvents);
        self::assertCount(2, $subEvents);

        return array_values($subEvents);
    }

    /**
     * @param array<string, mixed> $event
     */
    private function availability(array $event): string
    {
        self::assertIsArray($event['offers']);

        return (string) $event['offers']['availability'];
    }

    /**
     * @return array<string, string> question => answer (JSON-LD)
     */
    private function faqAnswers(Crawler $crawler): array
    {
        $answers = [];
        $faq = $this->node($crawler, 'FAQPage')['mainEntity'];
        self::assertIsArray($faq);
        foreach ($faq as $question) {
            $answers[$question['name']] = $question['acceptedAnswer']['text'];
        }

        return $answers;
    }
}
