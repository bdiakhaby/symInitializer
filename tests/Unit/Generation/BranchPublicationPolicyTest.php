<?php

declare(strict_types=1);

namespace App\Tests\Unit\Generation;

use App\Generation\Domain\Exception\ForbiddenBranchPublication;
use App\Generation\Domain\Model\BranchPublicationPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Cahier des charges §7.2 / AC-12 à AC-14 : seules develop et master sont publiables. */
final class BranchPublicationPolicyTest extends TestCase
{
    #[DataProvider('publishable')]
    public function testDevelopAndMasterArePublishable(string $ref): void
    {
        self::assertTrue(BranchPublicationPolicy::isPublishable($ref));
        BranchPublicationPolicy::assertPublishable($ref);
    }

    #[DataProvider('forbidden')]
    public function testEveryOtherBranchIsRefused(string $ref): void
    {
        self::assertFalse(BranchPublicationPolicy::isPublishable($ref));
        $this->expectException(ForbiddenBranchPublication::class);
        BranchPublicationPolicy::assertPublishable($ref);
    }

    /** @return iterable<string, array{string}> */
    public static function publishable(): iterable
    {
        yield 'master' => ['master'];
        yield 'develop' => ['develop'];
        yield 'ref complète master' => ['refs/heads/master'];
        yield 'ref complète develop' => ['refs/heads/develop'];
    }

    /** @return iterable<string, array{string}> */
    public static function forbidden(): iterable
    {
        yield 'feature' => ['feature/login'];
        yield 'hotfix' => ['hotfix/1.0.1'];
        yield 'main' => ['main'];
        yield 'casse différente' => ['Master'];
        yield 'préfixe trompeur' => ['develop-old'];
        yield 'ref feature' => ['refs/heads/feature/x'];
        yield 'vide' => [''];
    }
}
