<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Controller\Public\Sample\SampleView;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/', name: 'homepage', methods: ['GET'])]
final class HomepageController extends AbstractController
{
    public function __invoke(Request $request): Response
    {
        $game = RequestedGame::fromRequest($request);
        // TEMPORARY: replace SampleData with PublicTournamentQuery::overview($game) + partners() + freeTeams().
        $environment = (string) $this->getParameter('kernel.environment');
        $data = SampleView::data($request, $environment);

        return $this->render('public/homepage.html.twig', [
            'game' => $game,
            'teams' => $data->teams($game),
            'groups' => $data->groups($game),
            'brackets' => $data->brackets($game),
            'partners' => $data->partners(),
            'registration' => [
                'open' => !SampleView::registrationVariant($request, $environment, 'zavreno'),
                'action' => '/prihlaska', // path('registration_submit') once the route exists
                'freeTeams' => $data->freeTeams(),
            ],
            'registration_error' => SampleView::registrationVariant($request, $environment, 'chyba')
                ? 'Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.' : null,
            'registration_success' => SampleView::registrationVariant($request, $environment, 'ok')
                ? ['nickname' => 'Lipina_07', 'teamName' => 'Arsenal'] : null,
            'registration_values' => null,
            'refresh_url' => $request->getRequestUri(),
        ]);
    }
}
