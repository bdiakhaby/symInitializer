<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Health check : utilisé par Docker et par la supervision. Vérifie l'accès à la base.
 */
final readonly class HealthController
{
    public function __construct(private Connection $connection)
    {
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
            $database = 'ok';
        } catch (\Throwable) {
            $database = 'unavailable';
        }

        return new JsonResponse(['status' => 'ok' === $database ? 'ok' : 'degraded', 'database' => $database], 'ok' === $database ? 200 : 503);
    }
}
