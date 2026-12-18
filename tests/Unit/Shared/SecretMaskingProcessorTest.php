<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Infrastructure\Logging\SecretMaskingProcessor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** AC-10 : aucun secret en clair dans les journaux. */
final class SecretMaskingProcessorTest extends TestCase
{
    #[DataProvider('secrets')]
    public function testSecretsAreMasked(string $input, string $secret): void
    {
        $masked = SecretMaskingProcessor::mask($input);

        self::assertStringNotContainsString($secret, $masked);
        self::assertStringContainsString('***', $masked);
    }

    /** @return iterable<string, array{string, string}> */
    public static function secrets(): iterable
    {
        yield 'jeton GitHub' => ['push avec ghp_abcdefghijklmnopqrstuvwxyz0123', 'ghp_abcdefghijklmnopqrstuvwxyz0123'];
        yield 'PAT GitHub' => ['github_pat_11ABCDEFG0123456789_abcdefghijkl', 'github_pat_11ABCDEFG0123456789_abcdefghijkl'];
        yield 'jeton GitLab' => ['glpat-abcdefghij0123456789', 'glpat-abcdefghij0123456789'];
        yield 'champ JSON' => ['{"access_token":"s3cr3tValue","x":1}', 's3cr3tValue'];
        yield 'formulaire' => ['client_secret=topSecret&code=1', 'topSecret'];
        yield 'URL avec identifiants' => ['https://user:p4ss@gitlab.com/acme/x.git', 'p4ss'];
    }

    public function testHarmlessTextIsUnchanged(): void
    {
        self::assertSame('Génération 42 terminée.', SecretMaskingProcessor::mask('Génération 42 terminée.'));
    }
}
