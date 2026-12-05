<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Controller\Public\Sample\SampleView;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/skupina/{letter}', name: 'group_detail', requirements: ['letter' => '[a-d]'], methods: ['GET'])]
final class GroupDetailController extends AbstractController
{
    public function __invoke(Request $request, string $letter): Response
    {
        $game = RequestedGame::fromRequest($request);
        // TEMPORARY: replace with PublicTournamentQuery::groupDetail($game, GroupLetter::from(strtoupper($letter))).
        $group = SampleView::data($request, (string) $this->getParameter('kernel.environment'))->groupDetail($game, strtoupper($letter));

        return $this->render('public/group_detail.html.twig', [
            'game' => $game,
            'group' => $group,
            'refresh_url' => $request->getRequestUri(),
        ]);
    }
}
