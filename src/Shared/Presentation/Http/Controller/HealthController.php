<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Point de contrôle de vie de la plateforme (utilisé par Docker et la CI).
 * Ne dépend d'aucune ressource externe : il indique seulement que le noyau démarre.
 */
final class HealthController
{
    #[Route('/health', name: 'shared_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
