<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Opens (`otevrit` = 1) or closes (0) the registration of both competitions.
 */
#[Route('/admin/nastaveni/registrace', name: 'admin_registration', methods: ['POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class RegistrationController extends AdminController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $open = $request->request->getBoolean('otevrit');

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new SetRegistrationOpenCommand($open),
            $open ? 'Registrace je otevřená, na webu jde znovu přihlásit.' : 'Registrace je uzavřená, formulář na webu se skryl.',
            $this->tabUrl('admin_settings', $this->game($request)),
        );
    }
}
