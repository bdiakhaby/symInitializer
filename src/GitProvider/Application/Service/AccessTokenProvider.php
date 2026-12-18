<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Service;

use App\GitProvider\Application\Port\TokenCipher;
use App\GitProvider\Domain\Exception\GitProviderException;
use App\GitProvider\Domain\Port\GitConnectionRepository;
use Psr\Clock\ClockInterface;

/**
 * Fournit un jeton d'accès valide (rafraîchi si expiré), uniquement en mémoire.
 */
final readonly class AccessTokenProvider
{
    public function __construct(
        private GitConnectionRepository $connections,
        private GitProviderRegistry $registry,
        private TokenCipher $cipher,
        private ClockInterface $clock,
    ) {
    }

    public function for(string $userId, string $provider): string
    {
        $connection = $this->connections->forUserAndProvider($userId, $provider) ?? throw GitProviderException::notConnected($provider);
        if (!$connection->isExpired($this->clock->now())) {
            return $this->cipher->decrypt($connection->encryptedAccessToken(), $connection->cipherContext());
        }
        if (null === $connection->encryptedRefreshToken()) {
            throw new GitProviderException(\sprintf('La connexion %s a expiré : reconnectez votre compte.', ucfirst($provider)));
        }
        $tokens = $this->registry->oauth($provider)->refresh($this->cipher->decrypt($connection->encryptedRefreshToken(), $connection->cipherContext()));
        $connection->refreshTokens(
            $this->cipher->encrypt($tokens->accessToken, $connection->cipherContext()),
            null === $tokens->refreshToken ? null : $this->cipher->encrypt($tokens->refreshToken, $connection->cipherContext()),
            $tokens->expiresAt,
        );
        $this->connections->save($connection);

        return $tokens->accessToken;
    }
}
