<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/ochrana-osobnich-udaju', name: 'privacy', methods: ['GET'])]
final class PrivacyController extends AbstractController
{
    public function __invoke(Request $request): Response
    {
        return $this->render('public/privacy.html.twig', [
            'game' => RequestedGame::fromRequest($request),
        ]);
    }
}
