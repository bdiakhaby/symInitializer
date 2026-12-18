<?php

declare(strict_types=1);

namespace App\Tests\Unit\GitProvider;

use App\GitProvider\Domain\Exception\GitProviderException;
use App\GitProvider\Infrastructure\Crypto\SodiumTokenCipher;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** ADR-0007 / AC-09 : jetons chiffrés au repos, liés à leur contexte. */
final class SodiumTokenCipherTest extends TestCase
{
    public function testRoundTripWithoutPlaintextInCiphertext(): void
    {
        $cipher = new SodiumTokenCipher(self::key('k1'));
        $encrypted = $cipher->encrypt('gho_secretToken123', 'user|github|1');

        self::assertStringNotContainsString('gho_secretToken123', $encrypted);
        self::assertStringStartsWith('k1:', $encrypted);
        self::assertSame('gho_secretToken123', $cipher->decrypt($encrypted, 'user|github|1'));
        self::assertNotSame($encrypted, $cipher->encrypt('gho_secretToken123', 'user|github|1'), 'Nonce aléatoire attendu.');
    }

    public function testCiphertextIsBoundToItsContext(): void
    {
        $cipher = new SodiumTokenCipher(self::key('k1'));
        $encrypted = $cipher->encrypt('token', 'user-a|github|1');

        $this->expectException(GitProviderException::class);
        $cipher->decrypt($encrypted, 'user-b|github|1');
    }

    public function testTamperedCiphertextIsRejected(): void
    {
        $cipher = new SodiumTokenCipher(self::key('k1'));
        $encrypted = $cipher->encrypt('token', 'ctx');
        $tampered = substr($encrypted, 0, -4).(str_ends_with($encrypted, 'AAA=') ? 'BBB=' : 'AAA=');

        $this->expectException(GitProviderException::class);
        $cipher->decrypt($tampered, 'ctx');
    }

    public function testKeyRotationKeepsOldTokensReadable(): void
    {
        $old = self::key('k1');
        $encrypted = (new SodiumTokenCipher($old))->encrypt('token', 'ctx');

        $rotated = new SodiumTokenCipher(self::key('k2').','.$old);
        self::assertSame('token', $rotated->decrypt($encrypted, 'ctx'));
        self::assertTrue($rotated->needsReencryption($encrypted));
        self::assertStringStartsWith('k2:', $rotated->encrypt('token', 'ctx'));
    }

    public function testInvalidKeysAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SodiumTokenCipher('k1:'.base64_encode('trop-courte'));
    }

    public function testEmptyKeyConfigurationIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SodiumTokenCipher('');
    }

    private static function key(string $id): string
    {
        return $id.':'.base64_encode(sodium_crypto_aead_xchacha20poly1305_ietf_keygen());
    }
}
