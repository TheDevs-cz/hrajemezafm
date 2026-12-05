<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Entity\AdminUser;
use App\Query\AdminDashboardQuery;
use App\Query\ExportQuery;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Players of both competitions with personal data (also the GDPR export of the edition).
 */
#[Route('/admin/export/hraci.csv', name: 'admin_export_players', methods: ['GET'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class ExportPlayersController
{
    public function __invoke(ExportQuery $export, AdminDashboardQuery $dashboard): Response
    {
        return CsvResponse::create($export->playersCsv(), sprintf('hraci-%s.csv', $dashboard->edition()->slug));
    }
}
