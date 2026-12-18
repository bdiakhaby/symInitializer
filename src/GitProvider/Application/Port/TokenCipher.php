<?php

declare(strict_types=1);

namespace App\GitProvider\Application\Port;

use SensitiveParameter;

interface TokenCipher
{
    public function encrypt(#[SensitiveParameter] string $plaintext, string $context): string;

    public function decrypt(string $ciphertext, string $context): string;
}
