<?php

declare(strict_types=1);

namespace App\Controller\Admin\Results;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Controller\Admin\AdminController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * „Odehrány základní skupiny → nasadit do pavouků“. Part of the results flow, so a scorer may do it too.
 */
#[Route('/admin/vysledky/uzavrit', name: 'admin_groups_close', methods: ['POST'])]
final class CloseGroupsController extends AdminController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $game = $this->game($request);

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new CloseGroupsCommand($game),
            'Skupiny uzavřené. První dva jsou v hlavním pavouku, třetí a čtvrtý v pavouku poražených.',
            $this->tabUrl('admin_results', $game),
        );
    }
}
