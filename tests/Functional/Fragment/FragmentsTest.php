<?php

declare(strict_types=1);

namespace App\Tests\Functional\Fragment;

use App\Tests\Functional\Public\PublicWebTestCase;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;

final class FragmentsTest extends PublicWebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function fragments(): iterable
    {
        foreach (['fifa', 'nhl'] as $game) {
            yield "teams $game" => ['/_fragment/tymy?hra='.$game, 'teams'];
            yield "groups $game" => ['/_fragment/skupiny?hra='.$game, 'groups'];
            yield "bracket $game" => ['/_fragment/pavouk?hra='.$game, 'bracket'];
            yield "group detail $game" => ['/_fragment/skupina/b?hra='.$game, 'group-detail'];
        }
    }

    #[DataProvider('fragments')]
    public function testFragmentIsTheBareFrameAndNeverCached(string $url, string $frameId): void
    {
        $this->closedWithBracketResults(Game::Fifa);

        $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $html = trim((string) $response->getContent());
        self::assertStringStartsWith(sprintf('<turbo-frame id="%s"', $frameId), $html);
        self::assertStringEndsWith('</turbo-frame>', $html);
        self::assertStringNotContainsString('<html', $html);
        $this->assertNoCookies($url);
    }

    public function testFramesOnThePagesReloadFromTheFragmentRoutes(): void
    {
        $crawler = $this->client->request('GET', '/?hra=nhl');
        self::assertSame(
            ['/_fragment/tymy?hra=nhl', '/_fragment/skupiny?hra=nhl', '/_fragment/pavouk?hra=nhl'],
            $crawler->filter('turbo-frame[data-auto-refresh-target="frame"]')->each(static fn ($frame): string => (string) $frame->attr('data-refresh-src')),
        );
        // The registration form is never inside a refreshed frame: a reload must not reset what the visitor types.
        self::assertCount(0, $crawler->filter('turbo-frame form, turbo-frame input, turbo-frame select'));

        $crawler = $this->client->request('GET', '/skupina/c?hra=nhl');
        self::assertSame('/_fragment/skupina/c?hra=nhl', $crawler->filter('turbo-frame#group-detail')->attr('data-refresh-src'));
    }

    public function testLinksInsideFramesLeadToThePublicPages(): void
    {
        $crawler = $this->client->request('GET', '/_fragment/tymy?hra=nhl');

        self::assertSame(['/?hra=fifa#kluby', '/?hra=nhl#kluby'], $crawler->filter('.game-toggle__item')->each(static fn ($link): string => (string) $link->attr('href')));
        $freeTeams = json_decode((string) $crawler->filter('[data-free-teams]')->attr('data-free-teams'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($freeTeams);
        self::assertSame(['nhl'], array_keys($freeTeams));
        self::assertCount(32, $freeTeams['nhl']);

        $crawler = $this->client->request('GET', '/_fragment/skupiny?hra=nhl');
        self::assertSame('/skupina/a?hra=nhl', $crawler->filter('.groups__item .cta')->first()->attr('href'));
    }

    public function testUnknownGroupIsNotFound(): void
    {
        $this->client->request('GET', '/_fragment/skupina/x');

        self::assertResponseStatusCodeSame(404);
    }
}
