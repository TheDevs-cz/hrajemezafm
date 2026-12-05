<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Controller\Admin\AdminController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tab „Nastavení“. The confirmation of sending the payment details is a state of the same page, so it works without JS.
 */
abstract class SettingsTabController extends AdminController
{
    protected function renderSettings(Request $request, bool $confirmSend = false): Response
    {
        return $this->renderTab('admin/settings.html.twig', $request, 'settings', [
            'payment' => $this->query()->payment(),
            'confirm_send' => $confirmSend,
        ]);
    }
}
