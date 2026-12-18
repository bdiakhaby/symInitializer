<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\IssueApiTokenCommand;
use App\Identity\Application\Command\IssueApiTokenHandler;
use App\Identity\Application\Command\RevokeApiTokenHandler;
use App\Identity\Presentation\Http\Request\TokenRequest;
use App\Identity\Presentation\Security\SecurityUser;
use App\Shared\Presentation\Http\Problem\ProblemResponse;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1')]
#[OA\Tag(name: 'Authentification')]
final class AuthController extends AbstractController
{
    #[Route('/auth/token', name: 'api_auth_token', methods: ['POST'])]
    #[OA\Response(response: 201, description: 'Jeton émis', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'token', type: 'string'),
        new OA\Property(property: 'tokenType', type: 'string', example: 'Bearer'),
        new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time'),
    ]))]
    #[OA\Response(response: 401, description: 'Identifiants invalides', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: 429, description: 'Trop de tentatives', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function token(
        Request $request,
        #[MapRequestPayload] TokenRequest $payload,
        IssueApiTokenHandler $issue,
        RateLimiterFactoryInterface $apiLoginIpLimiter,
        RateLimiterFactoryInterface $apiLoginAccountLimiter,
        RateLimiterFactoryInterface $apiLoginAccountGlobalLimiter,
    ): JsonResponse {
        // Force brute (même principe que login_throttling de Symfony) : un compteur par adresse IP, contre une IP
        // qui essaie de nombreux comptes, et un par couple compte + IP, contre une IP qui s'acharne sur un compte.
        // Le compteur compte + IP évite qu'un tiers bloque le titulaire du compte depuis une autre adresse ;
        // un plafond par compte, toutes IP confondues et plus élevé, borne une attaque distribuée.
        $ip = $request->getClientIp() ?? 'unknown';
        $email = mb_strtolower(trim($payload->email));
        $byIp = $apiLoginIpLimiter->create($ip);
        $byAccount = $apiLoginAccountLimiter->create($email.'|'.$ip);
        $byAccountGlobal = $apiLoginAccountGlobalLimiter->create($email);
        foreach ([$byIp->consume(), $byAccount->consume(), $byAccountGlobal->consume()] as $limit) {
            if (!$limit->isAccepted()) {
                return ProblemResponse::create(429, 'Trop de tentatives : réessayez plus tard.', headers: [
                    'Retry-After' => (string) max(1, $limit->getRetryAfter()->getTimestamp() - time()),
                ]);
            }
        }

        $issued = $issue(new IssueApiTokenCommand($payload->email, $payload->password));
        $byAccount->reset(); // Connexion réussie : le compteur d'échecs de ce compte depuis cette IP repart de zéro.

        return $this->json(['token' => $issued->token, 'tokenType' => 'Bearer', 'expiresAt' => $issued->expiresAt], Response::HTTP_CREATED, [
            'Cache-Control' => 'no-store',
        ]);
    }

    #[Route('/auth/token', name: 'api_auth_revoke', methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'Jeton révoqué')]
    public function revoke(Request $request, RevokeApiTokenHandler $revoke): Response
    {
        $header = (string) $request->headers->get('Authorization');
        if (str_starts_with($header, 'Bearer ')) {
            $revoke(substr($header, 7));
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/me', name: 'api_me', methods: ['GET'])]
    #[OA\Response(response: 200, description: 'Utilisateur connecté', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'id', type: 'string'),
        new OA\Property(property: 'email', type: 'string'),
    ]))]
    public function me(#[CurrentUser] SecurityUser $user): JsonResponse
    {
        return $this->json(['id' => $user->id, 'email' => $user->getUserIdentifier()]);
    }
}
