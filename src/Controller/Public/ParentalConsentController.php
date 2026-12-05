<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/souhlas-zakonneho-zastupce', name: 'parental_consent', methods: ['GET'])]
final class ParentalConsentController extends AbstractController
{
    public function __invoke(Request $request): Response
    {
        return $this->render('public/parental_consent.html.twig', [
            'game' => RequestedGame::fromRequest($request),
        ]);
    }
}
