<?php

declare(strict_types=1);

namespace App\Controller\Fragment;

use App\Controller\Public\RequestedGame;
use App\Query\PublicTournamentQuery;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/_fragment/pavouk', name: 'fragment_bracket', methods: ['GET'])]
final readonly class BracketFragmentController
{
    public function __construct(
        private PublicTournamentQuery $query,
        private FragmentResponder $responder,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $game = RequestedGame::game($request);

        return $this->responder->render('public/frames/_bracket.html.twig', [
            'game' => $game->value,
            'overview' => $this->query->overview($game),
        ]);
    }
}
