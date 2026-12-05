<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Absolute public URLs (canonical, Open Graph, sitemap, JSON-LD, llms.txt) built from DEFAULT_URI, never from the
 * request host: the site also answers on www., IPs and localhost (TRUSTED_HOSTS), and those must not
 * canonicalise to themselves.
 */
final readonly class SiteUrl
{
    private string $base;

    public function __construct(
        private UrlGeneratorInterface $urls,
        #[Autowire('%env(DEFAULT_URI)%')]
        string $defaultUri,
    ) {
        $this->base = rtrim($defaultUri, '/');
    }

    /**
     * @param array<string, string> $parameters
     */
    public function route(string $route, array $parameters = []): string
    {
        return $this->path($this->urls->generate($route, $parameters));
    }

    /**
     * An absolute path („/pravidla“, „/assets/…“) or an already absolute URL.
     */
    public function path(string $path): string
    {
        if (str_contains($path, '://')) {
            return $path;
        }

        return $this->base.'/'.ltrim($path, '/');
    }
}
