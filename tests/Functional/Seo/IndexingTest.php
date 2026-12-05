<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Canonical URLs, Open Graph and the pages kept out of search results.
 */
final class IndexingTest extends SeoWebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function canonicalPages(): iterable
    {
        foreach (['fifa', 'nhl'] as $game) {
            yield "landing $game" => ['/?hra='.$game, '/'];
            yield "group $game" => ['/skupina/c?hra='.$game, '/skupina/c'];
            yield "rules $game" => ['/pravidla?hra='.$game, '/pravidla'];
            yield "prizes $game" => ['/o-co-se-hraje?hra='.$game, '/o-co-se-hraje'];
            yield "privacy $game" => ['/ochrana-osobnich-udaju?hra='.$game, '/ochrana-osobnich-udaju'];
        }
        yield 'landing without game' => ['/', '/'];
        yield 'unknown game' => ['/pravidla?hra=xbox', '/pravidla'];
    }

    #[DataProvider('canonicalPages')]
    public function testCanonicalIsTheCleanUrl(string $url, string $canonicalPath): void
    {
        $crawler = $this->client->request('GET', $url, server: ['HTTP_HOST' => 'www.hrajemezafm.online']);

        self::assertResponseIsSuccessful();
        $canonical = self::base().$canonicalPath;
        self::assertSame($canonical, $this->canonical($crawler), 'Canonical comes from DEFAULT_URI, not from the request host.');
        self::assertSame($canonical, $crawler->filter('link[rel="alternate"][hreflang="cs"]')->attr('href'));
        self::assertSame($canonical, $crawler->filter('link[rel="alternate"][hreflang="x-default"]')->attr('href'));
        self::assertSame($canonical, $this->meta($crawler, 'og:url'));
        self::assertSame('website', $this->meta($crawler, 'og:type'));
        self::assertSame('cs_CZ', $this->meta($crawler, 'og:locale'));
        self::assertSame(trim($crawler->filter('title')->text()), $this->meta($crawler, 'og:title'));
        self::assertSame($crawler->filter('meta[name="description"]')->attr('content'), $this->meta($crawler, 'og:description'));
        self::assertStringStartsWith(self::base().'/assets/images/og/og-image', (string) $this->meta($crawler, 'og:image'));
        self::assertSame('summary_large_image', $crawler->filter('meta[name="twitter:card"]')->attr('content'));
        self::assertStringNotContainsString('&amp;', (string) $crawler->filter('meta[name="description"]')->attr('content'), 'No double escaping.');
    }

    public function testTheOgImageIsServed(): void
    {
        $crawler = $this->client->request('GET', '/');
        $image = (string) $this->meta($crawler, 'og:image');

        $this->client->request('GET', substr($image, \strlen(self::base())));

        self::assertResponseIsSuccessful();
        $size = getimagesizefromstring((string) $this->client->getInternalResponse()->getContent());
        self::assertIsArray($size);
        self::assertSame([1200, 630], [$size[0], $size[1]]);
    }

    public function testBothGamesShareTheLandingPageMetadata(): void
    {
        $head = function (string $url): array {
            $crawler = $this->client->request('GET', $url);

            return [
                'title' => $crawler->filter('title')->text(),
                'description' => $crawler->filter('meta[name="description"]')->attr('content'),
                'canonical' => $this->canonical($crawler),
                'og' => $crawler->filter('meta[property^="og:"]')->each(static fn (Crawler $meta): string => $meta->attr('property').'='.$meta->attr('content')),
                'json-ld' => $this->jsonLd($crawler),
            ];
        };

        self::assertSame($head('/'), $head('/?hra=nhl'));
    }

    public function testFaviconsAndManifestAreLinked(): void
    {
        $crawler = $this->client->request('GET', '/pravidla');

        self::assertSame('/favicon.ico', $crawler->filter('link[rel="icon"][sizes="32x32"]')->attr('href'));
        self::assertSame('/favicon.svg', $crawler->filter('link[rel="icon"][type="image/svg+xml"]')->attr('href'));
        self::assertSame('/apple-touch-icon.png', $crawler->filter('link[rel="apple-touch-icon"]')->attr('href'));
        self::assertSame('/manifest.json', $crawler->filter('link[rel="manifest"]')->attr('href'));
        self::assertCount(1, $crawler->filter('meta[name="theme-color"]'));

        $public = \dirname(__DIR__, 3).'/public';
        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png', 'icon-maskable-512.png'] as $file) {
            self::assertFileExists($public.'/'.$file);
        }
        $manifest = json_decode((string) file_get_contents($public.'/manifest.json'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($manifest);
        self::assertSame('cs', $manifest['lang']);
        self::assertIsArray($manifest['icons']);
        foreach ($manifest['icons'] as $icon) {
            self::assertIsArray($icon);
            self::assertFileExists($public.$icon['src']);
        }
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function excludedUrls(): iterable
    {
        yield 'admin (redirect to login)' => ['GET', '/admin', 'noindex, nofollow'];
        yield 'admin tab' => ['GET', '/admin/vysledky', 'noindex, nofollow'];
        yield 'login' => ['GET', '/prihlaseni', 'noindex, nofollow'];
        yield 'fragment teams' => ['GET', '/_fragment/tymy', 'noindex'];
        yield 'fragment group' => ['GET', '/_fragment/skupina/a?hra=nhl', 'noindex'];
        yield 'registration endpoint (GET)' => ['GET', '/prihlaska', 'noindex, nofollow'];
        yield 'registration endpoint (POST)' => ['POST', '/prihlaska', 'noindex, nofollow'];
        yield 'parental consent' => ['GET', '/souhlas-zakonneho-zastupce', 'noindex, follow'];
        yield 'confirmation, signed or not' => ['GET', '/?hra=fifa&potvrzeni=D%C3%ADky', 'noindex, nofollow'];
        yield 'health check' => ['GET', '/-/health-check/liveness', 'noindex, nofollow'];
    }

    #[DataProvider('excludedUrls')]
    public function testExcludedUrlsSendNoindex(string $method, string $url, string $directive): void
    {
        $this->client->request($method, $url, 'POST' === $method ? ['registration' => []] : []);

        self::assertSame($directive, $this->client->getResponse()->headers->get('X-Robots-Tag'), $url);
    }

    public function testExcludedPagesHaveNoCanonical(): void
    {
        $crawler = $this->client->request('GET', '/souhlas-zakonneho-zastupce');
        self::assertSame('noindex, follow', $crawler->filter('meta[name="robots"]')->attr('content'));
        self::assertNull($this->canonical($crawler));
        self::assertCount(0, $crawler->filter('meta[property="og:url"]'));

        $crawler = $this->client->request('GET', '/?potvrzeni=x');
        self::assertResponseIsSuccessful();
        self::assertSame(self::base().'/', $this->canonical($crawler), 'A confirmation URL points search engines to the clean landing page.');
    }

    public function testAnonymousGetsStaySessionFree(): void
    {
        foreach (['/', '/?hra=nhl', '/skupina/a', '/pravidla', '/robots.txt', '/sitemap.xml', '/llms.txt'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            $this->assertNoCookies($url);
        }
    }

    private function meta(Crawler $crawler, string $property): ?string
    {
        $meta = $crawler->filter(sprintf('meta[property="%s"]', $property));
        self::assertCount(1, $meta, $property);

        return $meta->attr('content');
    }
}
