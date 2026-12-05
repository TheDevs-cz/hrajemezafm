<?php

declare(strict_types=1);

namespace App\Controller\Admin\Testing;

use App\Controller\Admin\AdminController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tab „Testování“ (brief §6.7). Exists only on a test instance (APP_TEST_TOOLS=1): every route is a 404 otherwise.
 */
abstract class TestingTabController extends AdminController
{
    protected function assertEnabled(): void
    {
        if (!$this->demo()->isEnabled()) {
            throw $this->createNotFoundException();
        }
    }

    protected function renderTesting(Request $request, bool $confirmReset = false): Response
    {
        return $this->renderTab('admin/testing.html.twig', $request, 'testing', ['confirm_reset' => $confirmReset]);
    }
}
