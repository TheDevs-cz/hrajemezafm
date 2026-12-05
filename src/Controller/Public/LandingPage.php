<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Query\PublicTournamentQuery;
use App\Tournament\Game;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Renders the landing page for the homepage (GET) and for a refused registration (POST, the form re-rendered with
 * the error and the submitted values).
 */
final readonly class LandingPage
{
    public function __construct(
        private PublicTournamentQuery $query,
        private Environment $twig,
        private RegistrationFormTimer $timer,
    ) {
    }

    /**
     * @param array<string, string|bool>|null $values submitted form values to fill in again (only what the visitor typed)
     */
    public function render(
        Game $game,
        ?string $success = null,
        ?string $error = null,
        ?array $values = null,
        ?string $startedAt = null,
        int $status = Response::HTTP_OK,
    ): Response {
        $overview = $this->query->overview($game);
        $other = Game::Fifa === $game ? Game::Nhl : Game::Fifa;
        // The form switches the game in the browser, so it needs the free teams and capacity of both games.
        $otherOverview = $this->query->overview($other);

        $response = new Response($this->twig->render('public/homepage.html.twig', [
            'game' => $game->value,
            'overview' => $overview,
            'partners' => $this->query->partners(),
            'registration' => [
                'open' => $overview->edition->registrationOpen,
                'freeTeams' => [
                    $game->value => $overview->freeTeams,
                    $other->value => $otherOverview->freeTeams,
                ],
                'full' => [
                    $game->value => $overview->full,
                    $other->value => $otherOverview->full,
                ],
                'startedAt' => $startedAt ?? $this->timer->issue(),
            ],
            'registration_error' => $error,
            'registration_success' => $success,
            'registration_values' => $values,
        ]), $status);

        if (null !== $success) {
            // The success URL is personal (nickname in a signed parameter): keep it out of shared caches and referrers.
            $response->setPrivate();
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
