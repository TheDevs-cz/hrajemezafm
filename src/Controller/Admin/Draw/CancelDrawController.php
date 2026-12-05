<?php

declare(strict_types=1);

namespace App\Controller\Admin\Draw;

use App\Command\CancelDraw\CancelDrawCommand;
use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET shows the confirmation (it says how many results get deleted), POST cancels the draw.
 */
#[Route('/admin/losovani/zrusit', name: 'admin_draw_cancel', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class CancelDrawController extends AdminController
{
    public function __invoke(Request $request): Response
    {
        $game = $this->game($request);
        if ($request->isMethod('POST')) {
            return $this->dispatchAndRedirect(
                $request,
                static fn (): object => new CancelDrawCommand($game),
                'Losování je zrušené.',
                $this->tabUrl('admin_draw', $game),
            );
        }

        return $this->renderTab('admin/draw.html.twig', $request, 'draw', [
            'draw' => $this->query()->draw($game),
            'confirm_cancel' => true,
        ]);
    }
}
