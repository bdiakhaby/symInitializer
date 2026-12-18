<?php

declare(strict_types=1);

namespace App\GitProvider\Domain\Model;

use DateTimeImmutable;

/**
 * Liaison entre un utilisateur de la plateforme et son compte GitHub/GitLab.
 * Les jetons sont stockés chiffrés (ADR-0007) : ce modèle ne voit jamais de jeton en clair.
 */
final class GitConnection
{
    public function __construct(
        private string $id,
        private string $userId,
        private string $provider,
        private string $accountId,
        private string $accountLogin,
        private string $encryptedAccessToken,
        private ?string $encryptedRefreshToken,
        private ?DateTimeImmutable $expiresAt,
        private string $scopes,
        private DateTimeImmutable $connectedAt,
    ) {
    }

    public function refreshTokens(string $encryptedAccessToken, ?string $encryptedRefreshToken, ?DateTimeImmutable $expiresAt): void
    {
        $this->encryptedAccessToken = $encryptedAccessToken;
        $this->encryptedRefreshToken = $encryptedRefreshToken ?? $this->encryptedRefreshToken;
        $this->expiresAt = $expiresAt;
    }

    public function isExpired(DateTimeImmutable $now): bool
    {
        return null !== $this->expiresAt && $this->expiresAt <= $now->modify('+60 seconds');
    }

    /**
     * Données associées au chiffrement : un jeton recopié sur une autre liaison ne se déchiffre pas.
     */
    public function cipherContext(): string
    {
        return $this->userId.'|'.$this->provider.'|'.$this->id;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function accountId(): string
    {
        return $this->accountId;
    }

    public function accountLogin(): string
    {
        return $this->accountLogin;
    }

    public function encryptedAccessToken(): string
    {
        return $this->encryptedAccessToken;
    }

    public function encryptedRefreshToken(): ?string
    {
        return $this->encryptedRefreshToken;
    }

    public function expiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function scopes(): string
    {
        return $this->scopes;
    }

    public function connectedAt(): DateTimeImmutable
    {
        return $this->connectedAt;
    }
}
