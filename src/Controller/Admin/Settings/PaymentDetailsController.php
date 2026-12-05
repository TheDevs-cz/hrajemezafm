<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Command\SetPaymentDetails\SetPaymentDetailsCommand;
use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Saves the bank account (`ucet`) and the payment note (`poznamka`) of the edition.
 */
#[Route('/admin/nastaveni/platebni-udaje', name: 'admin_payment_details', methods: ['POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class PaymentDetailsController extends AdminController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $account = $request->request->getString('ucet');
        $note = $request->request->getString('poznamka');
        $settings = $this->tabUrl('admin_settings', $this->game($request), [], 'platba');

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new SetPaymentDetailsCommand($account, $note),
            'Platební údaje jsou uložené.',
            $settings,
            oldInput: ['ucet' => $account, 'poznamka' => $note],
        );
    }
}
