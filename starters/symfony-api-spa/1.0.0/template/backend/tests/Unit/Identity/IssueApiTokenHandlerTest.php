<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity;

use App\Identity\Application\Command\IssueApiTokenCommand;
use App\Identity\Application\Command\IssueApiTokenHandler;
use App\Identity\Application\Port\PasswordVerifier;
use App\Identity\Domain\Exception\InvalidCredentials;
use App\Identity\Domain\Model\ApiToken;
use App\Identity\Domain\Model\User;
use App\Identity\Domain\Port\ApiTokenRepository;
use App\Identity\Domain\Port\UserRepository;
use App\Tests\Support\FixedClock;
use App\Tests\Support\SequentialIdGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Cas d'utilisation testé sans framework ni base : les ports sont remplacés par des doubles en mémoire.
 */
final class IssueApiTokenHandlerTest extends TestCase
{
    public function testValidCredentialsIssueAHashedTokenWithAnExpiry(): void
    {
        $tokens = $this->tokens();
        $handler = new IssueApiTokenHandler($this->users(), $tokens, $this->passwords(), new SequentialIdGenerator(), new FixedClock(new \DateTimeImmutable('2026-01-01 10:00:00')), 'PT8H');

        $issued = $handler(new IssueApiTokenCommand('Alice@Example.com ', 'secret'));

        self::assertStringStartsWith('tok_', $issued->token);
        self::assertEquals(new \DateTimeImmutable('2026-01-01 18:00:00'), $issued->expiresAt);
        self::assertCount(1, $tokens->saved);
        self::assertSame(ApiToken::hash($issued->token), $tokens->saved[0]->tokenHash(), 'seule l\'empreinte est stockée');
    }

    public function testWrongPasswordIsRejected(): void
    {
        $handler = new IssueApiTokenHandler($this->users(), $this->tokens(), $this->passwords(), new SequentialIdGenerator(), new FixedClock());

        $this->expectException(InvalidCredentials::class);
        $handler(new IssueApiTokenCommand('alice@example.com', 'mauvais'));
    }

    private function users(): UserRepository
    {
        return new class implements UserRepository {
            public function save(User $user): void
            {
            }

            public function byId(string $id): ?User
            {
                return null;
            }

            public function byEmail(string $email): ?User
            {
                return 'alice@example.com' === $email ? new User('u-1', $email, 'hash') : null;
            }
        };
    }

    private function passwords(): PasswordVerifier
    {
        return new class implements PasswordVerifier {
            public function isValid(User $user, #[\SensitiveParameter] string $plainPassword): bool
            {
                return 'secret' === $plainPassword;
            }

            public function spendEquivalentTime(#[\SensitiveParameter] string $plainPassword): void
            {
            }
        };
    }

    /**
     * @return ApiTokenRepository&object{saved: list<ApiToken>}
     */
    private function tokens(): ApiTokenRepository
    {
        return new class implements ApiTokenRepository {
            /** @var list<ApiToken> */
            public array $saved = [];

            public function save(ApiToken $token): void
            {
                $this->saved[] = $token;
            }

            public function remove(ApiToken $token): void
            {
            }

            public function byHash(string $tokenHash): ?ApiToken
            {
                return null;
            }

            public function removeExpired(\DateTimeImmutable $now): int
            {
                return 0;
            }
        };
    }
}
