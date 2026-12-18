<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Security;

use App\Shared\Presentation\Http\Problem\ProblemResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Réponses de sécurité de l'API au format problem+json : 401 (non authentifié) et 403 (interdit).
 */
final readonly class ApiSecurityResponder implements AuthenticationEntryPointInterface, AuthenticationFailureHandlerInterface, AccessDeniedHandlerInterface
{
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return ProblemResponse::create(401, 'Authentification requise : envoyez « Authorization: Bearer <jeton> ».', headers: ['WWW-Authenticate' => 'Bearer']);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return ProblemResponse::create(401, 'Jeton invalide ou expiré.', headers: ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
    }

    public function handle(Request $request, AccessDeniedException $accessDeniedException): Response
    {
        return ProblemResponse::create(403, 'Accès refusé.');
    }
}
