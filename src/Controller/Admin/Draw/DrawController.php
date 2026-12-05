<?php

declare(strict_types=1);

namespace App\Controller\Admin\Draw;

use App\Command\DrawGroups\DrawGroupsCommand;
use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tab „Losování“. POST runs the draw.
 */
#[Route('/admin/losovani', name: 'admin_draw', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class DrawController extends AdminController
{
    public function __invoke(Request $request): Response
    {
        $game = $this->game($request);
        if ($request->isMethod('POST')) {
            return $this->dispatchAndRedirect(
                $request,
                static fn (): object => new DrawGroupsCommand($game),
                'Hotovo, skupiny jsou rozlosované. Na webu se už ukazují.',
                $this->tabUrl('admin_draw', $game),
            );
        }

        return $this->renderTab('admin/draw.html.twig', $request, 'draw', [
            'draw' => $this->query()->draw($game),
            'confirm_cancel' => false,
        ]);
    }
}
