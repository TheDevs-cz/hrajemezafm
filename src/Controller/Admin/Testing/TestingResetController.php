<?php

declare(strict_types=1);

namespace App\Controller\Admin\Testing;

use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * „Obnovit výchozí stav“: GET asks „Smazat všechny hráče, výsledky i partnery?“, POST deletes them.
 */
#[Route('/admin/testovani/obnovit', name: 'admin_testing_reset', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class TestingResetController extends TestingTabController
{
    public function __invoke(Request $request): Response
    {
        $this->assertEnabled();
        if (!$request->isMethod('POST')) {
            return $this->renderTesting($request, confirmReset: true);
        }

        $demo = $this->demo();

        return $this->runAndRedirect(
            $request,
            static fn () => $demo->reset(),
            'Data jsou obnovená do výchozího stavu.',
            $this->tabUrl('admin_testing', $this->game($request)),
        );
    }
}
