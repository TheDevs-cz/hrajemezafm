<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use App\Controller\Admin\AdminController;
use App\Entity\AdminUser;
use App\Service\Text\CzechPlural;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GDPR: deletes the personal data of every player of the active edition. Irreversible, so the organiser has to
 * type the edition name.
 */
#[Route('/admin/nastaveni/anonymizace', name: 'admin_anonymize', methods: ['POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class AnonymizeEditionController extends AdminController
{
    public const string CONFIRMATION_MISMATCH = 'Pro potvrzení přepiš přesně název edice.';

    public function __invoke(Request $request): RedirectResponse
    {
        $edition = $this->query()->edition();
        $settings = $this->tabUrl('admin_settings', $this->game($request), [], 'gdpr');

        if ($this->hasValidCsrfToken($request) && trim($request->request->getString('potvrzeni')) !== $edition->name) {
            return $this->failed($request, self::CONFIRMATION_MISMATCH, $settings);
        }

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new AnonymizeEditionCommand($edition->slug),
            static fn (mixed $count): string => CzechPlural::choose(
                \is_int($count) ? $count : 0,
                'Osobní údaje {n} hráče jsou smazané. Přezdívky, týmy a výsledky zůstaly.',
                'Osobní údaje {n} hráčů jsou smazané. Přezdívky, týmy a výsledky zůstaly.',
                'Osobní údaje {n} hráčů jsou smazané. Přezdívky, týmy a výsledky zůstaly.',
            ),
            $settings,
        );
    }
}
