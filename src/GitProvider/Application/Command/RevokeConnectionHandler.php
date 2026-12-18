<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Command;

use App\GitProvider\Application\Port\TokenCipher;
use App\GitProvider\Application\Service\GitProviderRegistry;
use App\GitProvider\Domain\Port\GitConnectionRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Domain\Exception\NotFound;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Révocation (cahier des charges §6.4) : révocation chez le fournisseur puis suppression locale des jetons.
 * La suppression locale a lieu même si le fournisseur est injoignable (le résultat est signalé).
 */
final readonly class RevokeConnectionHandler
{
    public function __construct(
        private GitProviderRegistry $registry,
        private GitConnectionRepository $connections,
        private TokenCipher $cipher,
        private AuditTrail $audit,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return bool true si le fournisseur a confirmé la révocation
     */
    public function __invoke(string $userId, string $connectionId): bool
    {
        $connection = $this->connections->byId($connectionId);
        if (null === $connection || $connection->userId() !== $userId) {
            throw NotFound::of('Connexion', $connectionId);
        }
        $confirmed = false;
        try {
            $confirmed = $this->registry->oauth($connection->provider())->revoke(
                $this->cipher->decrypt($connection->encryptedAccessToken(), $connection->cipherContext()),
            );
        } catch (Throwable $e) {
            $this->logger->warning('Révocation distante impossible', ['provider' => $connection->provider(), 'error' => $e->getMessage()]);
        }
        $this->connections->remove($connection);
        $this->audit->record($userId, 'git.revoked', ['provider' => $connection->provider(), 'remote_confirmed' => $confirmed]);

        return $confirmed;
    }
}
