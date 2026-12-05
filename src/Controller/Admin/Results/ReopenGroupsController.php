<?php

declare(strict_types=1);

namespace App\Controller\Admin\Results;

use App\Command\ReopenGroups\ReopenGroupsCommand;
use App\Controller\Admin\AdminController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * „Znovu otevřít skupiny“: deletes the bracket results.
 */
#[Route('/admin/vysledky/otevrit', name: 'admin_groups_reopen', methods: ['POST'])]
final class ReopenGroupsController extends AdminController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $game = $this->game($request);

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new ReopenGroupsCommand($game),
            'Skupiny jsou znovu otevřené, výsledky pavouků se smazaly.',
            $this->tabUrl('admin_results', $game),
        );
    }
}
