<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Entity\AdminUser;
use App\Query\AdminDashboardQuery;
use App\Query\ExportQuery;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/export/vysledky.csv', name: 'admin_export_results', methods: ['GET'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class ExportResultsController
{
    public function __invoke(ExportQuery $export, AdminDashboardQuery $dashboard): Response
    {
        return CsvResponse::create($export->resultsCsv(), sprintf('vysledky-%s.csv', $dashboard->edition()->slug));
    }
}
