<?php

declare(strict_types=1);

namespace App\Controller\Admin\Partners;

use App\Command\AddPartner\AddPartnerCommand;
use App\Entity\AdminUser;
use App\Entity\PartnerType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tab „Partneři“. POST adds a partner („Přidat partnera“).
 */
#[Route('/admin/partneri', name: 'admin_partners', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class PartnersController extends PartnersTabController
{
    public function __invoke(Request $request): Response
    {
        $game = $this->game($request);
        if (!$request->isMethod('POST')) {
            return $this->renderPartners($request);
        }

        $form = $request->request;
        $name = trim($form->getString('nazev'));

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new AddPartnerCommand(
                $form->getString('nazev'),
                $form->getString('web'),
                PartnerType::tryFrom($form->getString('typ')) ?? PartnerType::Partner,
                self::uploadedLogo($request, 'logo'),
            ),
            sprintf('%s přidán mezi partnery, na webu už je vidět.', $name),
            $this->tabUrl('admin_partners', $game),
            onError: $this->tabUrl('admin_partners', $game, [], 'pridat'),
            oldInput: ['nazev' => $form->getString('nazev'), 'web' => $form->getString('web'), 'typ' => $form->getString('typ')],
        );
    }
}
