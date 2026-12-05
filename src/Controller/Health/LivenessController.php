<?php

declare(strict_types=1);

namespace App\Controller\Health;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Container / load-balancer / blackbox probe: the app runs and reaches its database.
 */
#[Route('/-/health-check/liveness', name: 'health_liveness', methods: ['GET', 'HEAD'])]
final readonly class LivenessController
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1')->fetchOne();
        } catch (\Throwable) {
            return new JsonResponse(['status' => 'error', 'database' => 'unreachable'], Response::HTTP_SERVICE_UNAVAILABLE, ['Cache-Control' => 'no-store']);
        }

        return new JsonResponse(['status' => 'ok'], headers: ['Cache-Control' => 'no-store']);
    }
}
