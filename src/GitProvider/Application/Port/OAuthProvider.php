<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Port;

use App\GitProvider\Domain\Model\OAuthTokens;
use App\GitProvider\Domain\Model\RemoteAccount;

/**
 * Connexion OAuth 2.0 (authorization code + PKCE) à un fournisseur Git (ADR-0005).
 */
interface OAuthProvider
{
    public function id(): string;

    public function label(): string;

    public function isConfigured(): bool;

    /**
     * @return list<string> scopes demandés, limités au nécessaire
     */
    public function scopes(): array;

    public function authorizationUrl(string $state, string $codeChallenge, string $redirectUri): string;

    public function exchangeCode(string $code, string $codeVerifier, string $redirectUri): OAuthTokens;

    public function refresh(string $refreshToken): OAuthTokens;

    /**
     * @return bool true si la révocation a été confirmée par le fournisseur
     */
    public function revoke(string $accessToken): bool;

    public function fetchAccount(string $accessToken): RemoteAccount;
}
