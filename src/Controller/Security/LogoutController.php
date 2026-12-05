<?php

declare(strict_types=1);

namespace App\Controller\Security;

use Symfony\Component\Routing\Attribute\Route;

/**
 * The firewall's logout listener handles this route before the controller runs. POST with the CSRF token (token id
 * „logout“, stateless) only, so a link on another site cannot sign the organiser out.
 */
#[Route('/odhlaseni', name: 'logout', methods: ['POST'])]
final class LogoutController
{
    public function __invoke(): never
    {
        throw new \LogicException('The firewall handles logout.');
    }
}
