<?php

declare(strict_types=1);

namespace App\Generation\Domain\Model;

use App\Generation\Domain\Exception\InvalidGenerationRequest;

/**
 * Dépôt distant de destination (mode B). Le moteur n'en connaît que des
 * valeurs neutres : identifiant du fournisseur, espace de noms, nom du dépôt.
 */
final readonly class RemoteTarget
{
    public function __construct(
        public string $provider,
        public string $namespace,
        public bool $createRepository,
        public bool $private = true,
    ) {
        if (!preg_match('/^[a-z][a-z0-9-]{1,20}$/', $provider)) {
            throw new InvalidGenerationRequest('Fournisseur Git invalide.');
        }
        if (!preg_match('#^[A-Za-z0-9][A-Za-z0-9._-]{0,99}(/[A-Za-z0-9][A-Za-z0-9._-]{0,99}){0,4}$#', $namespace) || str_contains($namespace, '..')) {
            throw new InvalidGenerationRequest('Organisation ou groupe Git invalide.');
        }
    }

    /**
     * @return array{provider: string, namespace: string, create: bool, private: bool}
     */
    public function toArray(): array
    {
        return ['provider' => $this->provider, 'namespace' => $this->namespace, 'create' => $this->createRepository, 'private' => $this->private];
    }

    /**
     * @param array{provider: string, namespace: string, create: bool, private?: bool} $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['provider'], $data['namespace'], $data['create'], $data['private'] ?? true);
    }
}
