<?php

declare(strict_types=1);

namespace App\Controller\Admin\Partners;

use App\Command\DeletePartner\DeletePartnerCommand;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET shows the inline confirmation, POST deletes the partner (the prototype deleted without asking).
 */
#[Route('/admin/partneri/{id}/smazat', name: 'admin_partner_delete', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class PartnerDeleteController extends PartnersTabController
{
    public function __invoke(Request $request, string $id): Response
    {
        $partner = null;
        foreach ($this->query()->partners() as $candidate) {
            if ($candidate->id === $id) {
                $partner = $candidate;
            }
        }
        if (null === $partner) {
            throw $this->createNotFoundException();
        }

        if (!$request->isMethod('POST')) {
            return $this->renderPartners($request, $partner);
        }

        $partnerId = self::uuid($partner->id);

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new DeletePartnerCommand($partnerId),
            sprintf('%s odebrán z partnerů.', $partner->name),
            $this->tabUrl('admin_partners', $this->game($request)),
        );
    }
}
