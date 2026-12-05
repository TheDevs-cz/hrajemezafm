<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * A refused registration is rendered at /prihlaska (the POST URL). Reloading or bookmarking that URL leads back to
 * the form on the landing page instead of a „Method not allowed“ error.
 */
#[Route('/prihlaska', name: 'registration_form', methods: ['GET'])]
final readonly class RegistrationFormController
{
    public function __construct(
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(Request $request): RedirectResponse
    {
        return new RedirectResponse($this->urls->generate('homepage', [RequestedGame::QUERY_PARAMETER => RequestedGame::fromRequest($request)]).'#prihlaska');
    }
}
