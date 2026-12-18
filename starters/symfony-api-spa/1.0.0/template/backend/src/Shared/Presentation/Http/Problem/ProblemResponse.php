<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http\Problem;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Erreur normalisée au format RFC 9457 « Problem Details for HTTP APIs » (application/problem+json).
 * Toutes les erreurs de l'API ont cette forme : le client n'a qu'un format à traiter.
 */
final class ProblemResponse extends JsonResponse
{
    /**
     * @param list<array{property: string, message: string}> $violations
     * @param array<string, string>                          $headers
     */
    public static function create(int $status, ?string $detail = null, array $violations = [], array $headers = []): self
    {
        $body = [
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$status] ?? 'Error',
            'status' => $status,
        ];
        if (null !== $detail && '' !== $detail) {
            $body['detail'] = $detail;
        }
        if ([] !== $violations) {
            $body['violations'] = $violations;
        }

        return new self($body, $status, ['Content-Type' => 'application/problem+json'] + $headers);
    }
}
