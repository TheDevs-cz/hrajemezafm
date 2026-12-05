<?php

declare(strict_types=1);

namespace App\Controller\Admin\Partners;

use App\Controller\Admin\AdminController;
use App\Query\View\PartnerView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class PartnersTabController extends AdminController
{
    protected function renderPartners(Request $request, ?PartnerView $deleting = null): Response
    {
        return $this->renderTab('admin/partners.html.twig', $request, 'partners', [
            'partners' => $this->query()->partners(),
            'deleting' => $deleting,
        ]);
    }
}
