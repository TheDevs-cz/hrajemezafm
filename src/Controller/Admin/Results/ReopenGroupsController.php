<?php

declare(strict_types=1);

namespace App\Controller\Admin\Results;

use App\Command\ReopenGroups\ReopenGroupsCommand;
use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * „Znovu otevřít skupiny“: deletes the bracket results, so only an admin may do it (a scorer can only close groups).
 */
#[Route('/admin/vysledky/otevrit', name: 'admin_groups_reopen', methods: ['POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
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
