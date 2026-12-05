<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The admin entry point. A scorer (results only) lands on the results tab instead of a 403, because the login
 * redirects everybody here.
 */
#[Route('/admin', name: 'admin_players', methods: ['GET'])]
final class PlayersController extends PlayersTabController
{
    public function __invoke(Request $request): Response
    {
        if (!$this->isGranted(AdminUser::ROLE_ADMIN)) {
            return $this->redirect($this->tabUrl('admin_results', $this->game($request)));
        }

        return $this->renderPlayers($request);
    }
}
