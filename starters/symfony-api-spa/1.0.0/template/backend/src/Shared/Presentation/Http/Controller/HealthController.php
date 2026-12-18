<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\Controller;

use Doctrine\DBAL\Connection;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Health check : utilisé par Docker, la supervision et le frontend. Vérifie l'accès à la base.
 */
final readonly class HealthController
{
    public function __construct(private Connection $connection)
    {
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    #[Route('/api/v1/health', name: 'api_health', methods: ['GET'])]
    #[OA\Tag(name: 'Supervision')]
    #[OA\Response(response: 200, description: 'Service opérationnel')]
    #[OA\Response(response: 503, description: 'Base de données indisponible')]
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
