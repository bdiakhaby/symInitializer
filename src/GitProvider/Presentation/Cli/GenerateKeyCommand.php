<?php

declare(strict_types=1);

namespace App\GitProvider\Presentation\Cli;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Génère une clé de chiffrement des jetons OAuth (XChaCha20-Poly1305, 32 octets).
 * La clé est affichée, jamais écrite dans un fichier versionné.
 */
#[AsCommand('symi:security:generate-key', 'Génère une clé pour TOKEN_ENCRYPTION_KEYS (à placer dans .env.local ou secrets:set).')]
final class GenerateKeyCommand
{
    public function __invoke(OutputInterface $output, #[Option('Identifiant de la clé (rotation : la nouvelle clé est placée en tête de liste).')] string $id = 'k1'): int
    {
        if (!preg_match('/^[a-z0-9]{1,16}$/', $id)) {
            $output->writeln('<error>Identifiant invalide : [a-z0-9]{1,16}.</error>');

            return 1;
        }
        $output->writeln($id.':'.base64_encode(sodium_crypto_aead_xchacha20poly1305_ietf_keygen()));

        return 0;
    }
}
