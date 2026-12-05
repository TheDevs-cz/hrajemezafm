<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use App\Tests\Functional\Public\PublicWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

abstract class SeoWebTestCase extends PublicWebTestCase
{
    /**
     * The public base URL (DEFAULT_URI), which every canonical and absolute URL must use, whatever the request host.
     */
    protected static function base(): string
    {
        $uri = $_SERVER['DEFAULT_URI'] ?? $_ENV['DEFAULT_URI'] ?? null;
        self::assertIsString($uri);

        return rtrim($uri, '/');
    }

    /**
     * Every JSON-LD block of the page, decoded (fails on invalid JSON).
     *
     * @return list<array<string, mixed>>
     */
    protected function jsonLd(Crawler $crawler): array
    {
        $blocks = [];
        foreach ($crawler->filter('script[type="application/ld+json"]') as $script) {
            $data = json_decode((string) $script->textContent, true, flags: \JSON_THROW_ON_ERROR);
            self::assertIsArray($data);
            self::assertSame('https://schema.org', $data['@context'] ?? null);
            $blocks[] = $data;
        }

        return $blocks;
    }

    /**
     * Nodes of the given @var, from @graph blocks and from single-node blocks.
     *
     * @return list<array<string, mixed>>
     */
    protected function nodes(Crawler $crawler, string $type): array
    {
        $found = [];
        foreach ($this->jsonLd($crawler) as $block) {
            $graph = $block['@graph'] ?? [$block];
            self::assertIsArray($graph);
            foreach ($graph as $node) {
                self::assertIsArray($node);
                if (($node['@type'] ?? null) === $type) {
                    $found[] = $node;
                }
            }
        }

        return $found;
    }

    /**
     * @return array<string, mixed>
     */
    protected function node(Crawler $crawler, string $type): array
    {
        $nodes = $this->nodes($crawler, $type);
        self::assertCount(1, $nodes, sprintf('Exactly one %s node.', $type));

        return $nodes[0];
    }

    /**
     * @param array<string, mixed> $node
     * @param list<string>         $keys
     */
    protected static function assertHasKeys(array $node, array $keys): void
    {
        foreach ($keys as $key) {
            self::assertArrayHasKey($key, $node, sprintf('%s needs "%s".', (string) ($node['@type'] ?? 'node'), $key));
            self::assertNotSame('', $node[$key], sprintf('%s: "%s" is empty.', (string) ($node['@type'] ?? 'node'), $key));
        }
    }

    protected function canonical(Crawler $crawler): ?string
    {
        $links = $crawler->filter('link[rel="canonical"]');
        self::assertLessThanOrEqual(1, $links->count());

        return $links->count() > 0 ? $links->attr('href') : null;
    }
}
