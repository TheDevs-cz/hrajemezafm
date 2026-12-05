<?php

declare(strict_types=1);

namespace App\Controller\Fragment;

use App\Controller\Public\RequestedGame;
use App\Query\PublicTournamentQuery;
use App\Tournament\GroupLetter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/_fragment/skupina/{letter}', name: 'fragment_group_detail', requirements: ['letter' => '[a-d]'], methods: ['GET'])]
final readonly class GroupDetailFragmentController
{
    public function __construct(
        private PublicTournamentQuery $query,
        private FragmentResponder $responder,
    ) {
    }

    public function __invoke(Request $request, string $letter): Response
    {
        $game = RequestedGame::game($request);

        return $this->responder->render('public/frames/_group_detail.html.twig', [
            'game' => $game->value,
            'group' => $this->query->groupDetail($game, GroupLetter::from(strtoupper($letter))),
        ]);
    }
}
