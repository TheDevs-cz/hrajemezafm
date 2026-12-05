<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use App\Controller\Seo\RobotsHeaderListener;
use App\Tournament\Game;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class RobotsAndSitemapTest extends SeoWebTestCase
{
    private const string SITEMAP_NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public function testRobotsTxtAllowsThePublicSiteAndPointsToTheSitemap(): void
    {
        $this->client->request('GET', '/robots.txt');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/plain; charset=UTF-8');
        $lines = explode("\n", (string) $this->client->getResponse()->getContent());
        self::assertContains('User-agent: *', $lines);
        self::assertContains('Allow: /', $lines);
        foreach (['/admin', '/prihlaseni', '/prihlaska', '/_fragment/'] as $path) {
            self::assertContains('Disallow: '.$path, $lines);
        }
        self::assertNotContains('Disallow: /', $lines, 'The public site must stay crawlable.');
        self::assertContains('Sitemap: '.self::base().'/sitemap.xml', $lines);
        $this->assertNoCookies('/robots.txt');
    }

    public function testSitemapIsValidXmlWithTheIndexablePages(): void
    {
        $locations = $this->sitemap();

        self::assertSame([
            self::base().'/',
            self::base().'/skupina/a',
            self::base().'/skupina/b',
            self::base().'/skupina/c',
            self::base().'/skupina/d',
            self::base().'/pravidla',
            self::base().'/o-co-se-hraje',
            self::base().'/ochrana-osobnich-udaju',
        ], array_keys($locations));
        foreach ($locations as $loc => $lastmod) {
            self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/D', (string) $lastmod, $loc);
        }
        $this->assertNoCookies('/sitemap.xml');
    }

    public function testEverySitemapUrlIsIndexableAndCanonicalToItself(): void
    {
        // With kernel.debug (dev, test) Symfony marks every response „noindex“; production (APP_DEBUG=0) does not.
        $debugRobots = self::getContainer()->getParameter('kernel.debug') ? 'noindex' : null;
        foreach (array_keys($this->sitemap()) as $loc) {
            $path = substr($loc, \strlen(self::base()));
            $crawler = $this->client->request('GET', $path);

            self::assertResponseIsSuccessful($path);
            self::assertSame($debugRobots, $this->client->getResponse()->headers->get('X-Robots-Tag'), $path);
            self::assertNull($this->robotsHeaderOnProduction($path), $path.' must not send X-Robots-Tag.');
            self::assertCount(0, $crawler->filter('meta[name="robots"]'), $path);
            self::assertSame($loc, $this->canonical($crawler), $path);
            self::assertCount(1, $crawler->filter('h1'), $path.' has one h1.');
        }
    }

    public function testLastmodOfTheLivePagesFollowsTheTournamentData(): void
    {
        // Later than any template file time, so the data decides.
        $this->register(Game::Nhl);
        $this->connection()->executeStatement("UPDATE player SET created_at = '2099-11-30 18:00:00'");

        $locations = $this->sitemap();

        self::assertSame('2099-11-30', $locations[self::base().'/']);
        self::assertSame('2099-11-30', $locations[self::base().'/skupina/a']);
        self::assertNotSame('2099-11-30', $locations[self::base().'/pravidla'], 'Static pages only change with their template.');
    }

    /**
     * The X-Robots-Tag of App\Controller\Seo\RobotsHeaderListener alone (no debug listener), for a GET of $path.
     */
    private function robotsHeaderOnProduction(string $path): ?string
    {
        $request = Request::create($path);
        $response = new Response();
        new RobotsHeaderListener()(new ResponseEvent(self::$kernel ?? self::bootKernel(), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        return $response->headers->get('X-Robots-Tag');
    }

    /**
     * @return array<string, string|null> loc => lastmod
     */
    private function sitemap(): array
    {
        $this->client->request('GET', '/sitemap.xml');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');

        $document = new \DOMDocument();
        self::assertTrue($document->loadXML((string) $this->client->getResponse()->getContent(), \LIBXML_NONET));
        self::assertSame('urlset', $document->documentElement?->localName);
        self::assertSame(self::SITEMAP_NAMESPACE, $document->documentElement->namespaceURI);

        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('s', self::SITEMAP_NAMESPACE);
        $locations = [];
        foreach ($xpath->query('/s:urlset/s:url') ?: [] as $url) {
            self::assertInstanceOf(\DOMElement::class, $url);
            $loc = $xpath->evaluate('string(s:loc)', $url);
            $lastmod = $xpath->evaluate('string(s:lastmod)', $url);
            self::assertIsString($loc);
            self::assertIsString($lastmod);
            $locations[$loc] = '' === $lastmod ? null : $lastmod;
        }

        return $locations;
    }
}
