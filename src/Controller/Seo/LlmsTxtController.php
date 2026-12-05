<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use App\Entity\Competition;
use App\Query\PublicTournamentQuery;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * /llms.txt (llmstxt.org): the tournament in a few lines of Markdown for AI assistants and answer engines: what,
 * when, where, who, price, format, how to register, plus the rules and the FAQ and links to the pages. Live values
 * (date, venue, fee, registration state, occupancy) come from the active edition.
 */
#[Route('/llms.txt', name: 'seo_llms_txt', methods: ['GET', 'HEAD'])]
final readonly class LlmsTxtController
{
    public function __construct(
        private PublicTournamentQuery $query,
        private TournamentFacts $facts,
        private SiteUrl $siteUrl,
        private Environment $twig,
    ) {
    }

    public function __invoke(): Response
    {
        $edition = $this->query->edition();
        $players = [];
        foreach (Game::cases() as $game) {
            $players[$game->value] = $this->query->overview($game)->playerCount;
        }
        $groups = [];
        foreach (GroupLetter::cases() as $letter) {
            $groups[$letter->value] = $this->siteUrl->route('group_detail', ['letter' => strtolower($letter->value)]);
        }

        $body = $this->twig->render('public/llms.txt.twig', [
            'edition' => $edition,
            'event_date' => $this->facts->eventDate($edition),
            'venue' => $this->facts->venueSentence($edition),
            'capacity' => Competition::MAX_PLAYERS,
            'players' => $players,
            'programme' => $this->facts->programme(),
            'rules' => ['fifa' => $this->facts->rules(Game::Fifa), 'nhl' => $this->facts->rules(Game::Nhl)],
            'faq' => $this->facts->faq($edition),
            'urls' => [
                'home' => $this->siteUrl->route('homepage'),
                'rules' => $this->siteUrl->route('rules'),
                'rules_nhl' => $this->siteUrl->route('rules', ['hra' => 'nhl']),
                'prizes' => $this->siteUrl->route('prizes'),
                'privacy' => $this->siteUrl->route('privacy'),
                'consent' => $this->siteUrl->route('parental_consent'),
                'groups' => $groups,
            ],
        ]);

        return new Response($body, Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }
}
