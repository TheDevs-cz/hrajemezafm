<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use App\Tournament\GroupLetter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * XML sitemap of the indexable public pages, one URL each (the `?hra=` variants canonicalise to these).
 */
#[Route('/sitemap.xml', name: 'seo_sitemap', methods: ['GET', 'HEAD'])]
final readonly class SitemapController
{
    public function __construct(
        private SiteUrl $siteUrl,
        private ContentFreshness $freshness,
    ) {
    }

    public function __invoke(): Response
    {
        $data = $this->freshness->tournamentData();

        $pages = [['homepage', [], 'public/homepage.html.twig', true]];
        foreach (GroupLetter::cases() as $letter) {
            $pages[] = ['group_detail', ['letter' => strtolower($letter->value)], 'public/group_detail.html.twig', true];
        }
        $pages[] = ['rules', [], 'public/rules.html.twig', false];
        $pages[] = ['prizes', [], 'public/prizes.html.twig', false];
        $pages[] = ['privacy', [], 'public/privacy.html.twig', false];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($pages as [$route, $parameters, $template, $live]) {
            $modified = array_filter([$this->freshness->template($template), $live ? $data : null]);
            $xml .= '  <url><loc>'.htmlspecialchars($this->siteUrl->route($route, $parameters), \ENT_XML1 | \ENT_QUOTES, 'UTF-8').'</loc>';
            if ([] !== $modified) {
                $xml .= '<lastmod>'.max($modified)->format('Y-m-d').'</lastmod>';
            }
            $xml .= "</url>\n";
        }
        $xml .= "</urlset>\n";

        return new Response($xml, Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
