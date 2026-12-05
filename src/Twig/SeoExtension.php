<?php

declare(strict_types=1);

namespace App\Twig;

use App\Controller\Seo\SiteUrl;
use App\Controller\Seo\StructuredData;
use App\Controller\Seo\TournamentFacts;
use App\Tournament\Game;
use Twig\Attribute\AsTwigFunction;

/**
 * Head metadata for the public pages (canonical, Open Graph, JSON-LD) and the shared tournament facts (programme,
 * rules), see App\Controller\Seo.
 */
final readonly class SeoExtension
{
    public function __construct(
        private SiteUrl $siteUrl,
        private StructuredData $structuredData,
        private TournamentFacts $facts,
    ) {
    }

    /**
     * Absolute public URL of a path (from DEFAULT_URI, never the request host).
     */
    #[AsTwigFunction('site_url')]
    public function siteUrl(string $path): string
    {
        return $this->siteUrl->path($path);
    }

    #[AsTwigFunction('og_image_url')]
    public function ogImageUrl(): string
    {
        return $this->structuredData->imageUrl();
    }

    /**
     * BreadcrumbList JSON-LD (already escaped for a <script> element).
     *
     * @param list<array{name: string, path: string}> $trail absolute paths after the landing page
     */
    #[AsTwigFunction('breadcrumb_json_ld', isSafe: ['html'])]
    public function breadcrumbJsonLd(array $trail): string
    {
        return $this->structuredData->breadcrumbs(array_map(fn (array $item): array => [
            'name' => $item['name'],
            'url' => $this->siteUrl->path($item['path']),
        ], $trail));
    }

    /**
     * @return list<array{time: string, title: string, note: string}>
     */
    #[AsTwigFunction('tournament_programme')]
    public function programme(): array
    {
        return $this->facts->programme();
    }

    /**
     * @return list<array{title: string, text: string}>
     */
    #[AsTwigFunction('tournament_rules')]
    public function rules(string $game): array
    {
        return $this->facts->rules(Game::tryFrom($game) ?? Game::Fifa);
    }
}
