<?php

declare(strict_types=1);

namespace App\GitProvider\Infrastructure\Crypto;

use App\GitProvider\Application\Port\TokenCipher;
use App\GitProvider\Domain\Exception\GitProviderException;
use InvalidArgumentException;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Chiffrement AEAD XChaCha20-Poly1305 (libsodium) des jetons OAuth (ADR-0007).
 *
 * Format stocké : « <keyId>:<base64(nonce)>:<base64(chiffré)> ».
 * Clés : TOKEN_ENCRYPTION_KEYS = « id1:base64key1,id0:base64key0 » — la première chiffre,
 * toutes déchiffrent (rotation).
 */
final class SodiumTokenCipher implements TokenCipher
{
    /** @var array<string, string> */
    private array $keys = [];

    private string $currentKeyId;

    public function __construct(#[Autowire('%env(TOKEN_ENCRYPTION_KEYS)%')] #[SensitiveParameter] string $keys)
    {
        foreach (array_filter(array_map(trim(...), explode(',', $keys))) as $definition) {
            [$id, $encoded] = array_pad(explode(':', $definition, 2), 2, '');
            $key = base64_decode($encoded, true);
            if (!preg_match('/^[a-z0-9]{1,16}$/', $id) || false === $key || \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES !== \strlen($key)) {
                throw new InvalidArgumentException('TOKEN_ENCRYPTION_KEYS invalide : attendu « id:base64(32 octets) ».');
            }
            $this->keys[$id] ??= $key;
            $this->currentKeyId ??= $id;
        }
        if ([] === $this->keys) {
            throw new InvalidArgumentException('TOKEN_ENCRYPTION_KEYS est vide : générez une clé avec « php bin/console symi:security:generate-key » et placez-la dans .env.local (ou secrets:set en production).');
        }
    }

    public function encrypt(#[SensitiveParameter] string $plaintext, string $context): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $context, $nonce, $this->keys[$this->currentKeyId]);

        return $this->currentKeyId.':'.base64_encode($nonce).':'.base64_encode($ciphertext);
    }

    public function decrypt(string $ciphertext, string $context): string
    {
        $parts = explode(':', $ciphertext, 3);
        if (3 !== \count($parts) || !isset($this->keys[$parts[0]])) {
            throw new GitProviderException('Jeton illisible : reconnectez votre compte Git.');
        }
        $nonce = base64_decode($parts[1], true);
        $data = base64_decode($parts[2], true);
        $plaintext = false === $nonce || false === $data
            ? false
            : sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($data, $context, $nonce, $this->keys[$parts[0]]);
        if (false === $plaintext) {
            throw new GitProviderException('Jeton illisible : reconnectez votre compte Git.');
        }

        return $plaintext;
    }

    public function needsReencryption(string $ciphertext): bool
    {
        return !str_starts_with($ciphertext, $this->currentKeyId.':');
    }
}
