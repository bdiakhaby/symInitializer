<?php

declare(strict_types=1);

namespace App\Tests\Unit\Generation;

use App\Generation\Domain\Exception\GenerationStateException;
use App\Generation\Domain\Model\CommitMode;
use App\Generation\Domain\Model\Generation;
use App\Generation\Domain\Model\GenerationRequest;
use App\Generation\Domain\Model\GenerationStatus;
use App\Generation\Domain\Model\ProjectSettings;
use App\Generation\Domain\Model\Step;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class GenerationTest extends TestCase
{
    public function testSuccessfulLifecycle(): void
    {
        $generation = $this->generation();
        self::assertSame(GenerationStatus::Pending, $generation->status());

        $generation->start(new DateTimeImmutable('2026-01-01 10:00:01'));
        $generation->stepStarted(Step::ReceiveParameters);
        $generation->stepCompleted(Step::ReceiveParameters, 'ok');
        $generation->succeed('abc', [], new DateTimeImmutable('2026-01-01 10:00:05'));

        self::assertSame(GenerationStatus::Succeeded, $generation->status());
        self::assertSame('abc', $generation->fingerprint());
        self::assertSame(1, $generation->attempts());
        self::assertTrue($generation->isOwnedBy('owner'));
        self::assertFalse($generation->isOwnedBy('other'));
    }

    public function testFailureIsExplainedAndRetryResetsSteps(): void
    {
        $generation = $this->generation();
        $generation->start(new DateTimeImmutable());
        $generation->fail(Step::Publish, 'Dépôt distant injoignable.', new DateTimeImmutable());

        self::assertSame(GenerationStatus::Failed, $generation->status());
        self::assertSame('Dépôt distant injoignable.', $generation->error());

        $generation->retry();
        self::assertSame(GenerationStatus::Pending, $generation->status());
        self::assertNull($generation->error());
        foreach ($generation->steps() as $step) {
            self::assertSame('pending', $step['state']);
        }
    }

    public function testOnlyAFailedGenerationCanBeRetried(): void
    {
        $this->expectException(GenerationStateException::class);
        $this->generation()->retry();
    }

    public function testRetriesAreCapped(): void
    {
        $generation = $this->generation();
        for ($i = 0; $i < Generation::MAX_ATTEMPTS; ++$i) {
            $generation->start(new DateTimeImmutable());
            $generation->fail(Step::Publish, 'échec', new DateTimeImmutable());
            if ($i < Generation::MAX_ATTEMPTS - 1) {
                $generation->retry();
            }
        }

        $this->expectException(GenerationStateException::class);
        $generation->retry();
    }

    public function testCannotSucceedWithoutRunning(): void
    {
        $this->expectException(GenerationStateException::class);
        $this->generation()->succeed('x', [], new DateTimeImmutable());
    }

    private function generation(): Generation
    {
        return Generation::requested(
            'id-1',
            'owner',
            new GenerationRequest('symfony-twig', '1.0.0', new ProjectSettings('demo', '', 'acme', 'demo'), [], CommitMode::LocalOnly),
            new DateTimeImmutable('2026-01-01 10:00:00'),
        );
    }
}
