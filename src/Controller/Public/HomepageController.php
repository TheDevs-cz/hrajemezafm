<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/', name: 'homepage', methods: ['GET'])]
final readonly class HomepageController
{
    /** Query parameter with the success text after a registration (signed, short-lived, see RegistrationController). */
    public const string SUCCESS_PARAMETER = 'potvrzeni';

    public function __construct(
        private LandingPage $landingPage,
        private UriSigner $uriSigner,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $success = null;
        if ($request->query->has(self::SUCCESS_PARAMETER) && $this->uriSigner->checkRequest($request)) {
            $success = $request->query->getString(self::SUCCESS_PARAMETER);
        }

        return $this->landingPage->render(RequestedGame::game($request), success: $success);
    }
}
