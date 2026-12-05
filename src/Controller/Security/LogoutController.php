<?php

declare(strict_types=1);

namespace App\Controller\Security;

use Symfony\Component\Routing\Attribute\Route;

/**
 * The firewall's logout listener handles this route before the controller runs.
 */
#[Route('/odhlaseni', name: 'logout', methods: ['GET', 'POST'])]
final class LogoutController
{
    public function __invoke(): never
    {
        throw new \LogicException('The firewall handles logout.');
    }
}
