<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tab „Nastavení“: registration open/closed and the GDPR tools of the edition.
 */
#[Route('/admin/nastaveni', name: 'admin_settings', methods: ['GET'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class SettingsController extends AdminController
{
    public function __invoke(Request $request): Response
    {
        return $this->renderTab('admin/settings.html.twig', $request, 'settings');
    }
}
