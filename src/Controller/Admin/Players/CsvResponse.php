<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

final class CsvResponse
{
    public static function create(string $csv, string $fileName): Response
    {
        return new Response($csv, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName, 'export.csv'),
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
