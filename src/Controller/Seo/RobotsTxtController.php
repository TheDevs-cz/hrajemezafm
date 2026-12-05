<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * robots.txt: everything public may be crawled (search engines and AI assistants alike); the admin, login, the
 * registration endpoint and the live fragments are not worth crawling. A route rather than a file in public/, so the
 * sitemap URL follows DEFAULT_URI on every environment.
 */
#[Route('/robots.txt', name: 'seo_robots', methods: ['GET', 'HEAD'])]
final readonly class RobotsTxtController
{
    public function __construct(
        private SiteUrl $siteUrl,
    ) {
    }

    public function __invoke(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /prihlaseni',
            'Disallow: /odhlaseni',
            'Disallow: /prihlaska',
            'Disallow: /_fragment/',
            '',
            'Sitemap: '.$this->siteUrl->route('seo_sitemap'),
            '',
        ];

        return new Response(implode("\n", $lines), Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
