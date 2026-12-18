<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Command;

use App\GitProvider\Application\Port\TokenCipher;
use App\GitProvider\Application\Service\GitProviderRegistry;
use App\GitProvider\Domain\Exception\GitProviderException;
use App\GitProvider\Domain\Model\GitConnection;
use App\GitProvider\Domain\Port\GitConnectionRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Application\Port\IdGenerator;
use Psr\Clock\ClockInterface;

/**
 * Fin du flux OAuth : échange du code, identification du compte, stockage chiffré.
 */
final readonly class CompleteConnectionHandler
{
    public function __construct(
        private GitProviderRegistry $registry,
        private GitConnectionRepository $connections,
        private TokenCipher $cipher,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(string $userId, string $provider, string $code, string $codeVerifier, string $redirectUri): GitConnection
    {
        $oauth = $this->registry->oauth($provider);
        if (!$oauth->isConfigured()) {
            throw GitProviderException::notConfigured($provider);
        }
        $tokens = $oauth->exchangeCode($code, $codeVerifier, $redirectUri);
        $account = $oauth->fetchAccount($tokens->accessToken);

        $existing = $this->connections->forUserAndProvider($userId, $provider);
        if (null !== $existing) {
            $this->connections->remove($existing);
        }
        $id = $this->ids->next();
        $context = $userId.'|'.$provider.'|'.$id;
        $connection = new GitConnection(
            $id,
            $userId,
            $provider,
            $account->id,
            $account->login,
            $this->cipher->encrypt($tokens->accessToken, $context),
            null === $tokens->refreshToken ? null : $this->cipher->encrypt($tokens->refreshToken, $context),
            $tokens->expiresAt,
            $tokens->scopes,
            $this->clock->now(),
        );
        $this->connections->save($connection);
        $this->audit->record($userId, 'git.connected', ['provider' => $provider, 'account' => $account->login, 'scopes' => $tokens->scopes]);

        return $connection;
    }
}
