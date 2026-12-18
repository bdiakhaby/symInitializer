<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Application\Port\PasswordVerifier;
use App\Identity\Domain\Exception\InvalidCredentials;
use App\Identity\Domain\Model\ApiToken;
use App\Identity\Domain\Port\ApiTokenRepository;
use App\Identity\Domain\Port\UserRepository;
use App\Shared\Domain\Port\Clock;
use App\Shared\Domain\Port\IdGenerator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Échange e-mail + mot de passe contre un jeton d'API à durée limitée.
 */
final readonly class IssueApiTokenHandler
{
    public function __construct(
        private UserRepository $users,
        private ApiTokenRepository $tokens,
        private PasswordVerifier $passwords,
        private IdGenerator $ids,
        private Clock $clock,
        #[Autowire('%app.api_token_ttl%')] private string $ttl = 'PT8H',
    ) {
    }

    public function __invoke(IssueApiTokenCommand $command): IssuedApiToken
    {
        $user = $this->users->byEmail(mb_strtolower(trim($command->email)));
        if (null === $user) {
            $this->passwords->spendEquivalentTime($command->password);

            throw new InvalidCredentials();
        }
        if (!$this->passwords->isValid($user, $command->password)) {
            throw new InvalidCredentials();
        }

        $plain = 'tok_'.bin2hex(random_bytes(32));
        $now = $this->clock->now();
        $expiresAt = $now->add(new \DateInterval($this->ttl));
        $this->tokens->removeExpired($now);
        $this->tokens->save(new ApiToken($this->ids->next(), $user->id(), ApiToken::hash($plain), $now, $expiresAt));

        return new IssuedApiToken($plain, $expiresAt);
    }
}
