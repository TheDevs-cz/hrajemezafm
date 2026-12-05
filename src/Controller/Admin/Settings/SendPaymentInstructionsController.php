<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Command\SendPendingPaymentInstructions\SendPendingPaymentInstructionsCommand;
use App\Entity\AdminUser;
use App\Service\Text\CzechPlural;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET shows the confirmation (how many players get the e-mail), POST sends the payment details to the reserved
 * players who have not received the bank account yet.
 */
#[Route('/admin/nastaveni/platebni-udaje/odeslat', name: 'admin_payment_instructions_send', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class SendPaymentInstructionsController extends SettingsTabController
{
    public const string NOTHING_TO_SEND = 'Platební údaje už mají všichni rezervovaní hráči. Nikomu nic neodešlo.';

    public function __invoke(Request $request): Response
    {
        if (!$request->isMethod('POST')) {
            return $this->renderSettings($request, confirmSend: true);
        }

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new SendPendingPaymentInstructionsCommand(),
            static fn (mixed $count): string => 0 === $count || !\is_int($count) ? self::NOTHING_TO_SEND : CzechPlural::choose(
                $count,
                'Platební údaje jsme poslali {n} hráči.',
                'Platební údaje jsme poslali {n} hráčům.',
                'Platební údaje jsme poslali {n} hráčům.',
            ),
            $this->tabUrl('admin_settings', $this->game($request), [], 'platba'),
        );
    }
}
