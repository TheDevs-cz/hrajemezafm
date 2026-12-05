<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Query\PublicTournamentQuery;
use App\Tournament\GroupLetter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/skupina/{letter}', name: 'group_detail', requirements: ['letter' => '[a-d]'], methods: ['GET'])]
final class GroupDetailController extends AbstractController
{
    public function __construct(
        private readonly PublicTournamentQuery $query,
    ) {
    }

    public function __invoke(Request $request, string $letter): Response
    {
        $game = RequestedGame::game($request);

        return $this->render('public/group_detail.html.twig', [
            'game' => $game->value,
            'group' => $this->query->groupDetail($game, GroupLetter::from(strtoupper($letter))),
        ]);
    }
}
