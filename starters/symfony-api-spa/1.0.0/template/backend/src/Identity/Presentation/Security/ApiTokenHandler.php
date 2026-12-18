<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Security;

use App\Identity\Domain\Model\ApiToken;
use App\Identity\Domain\Port\ApiTokenRepository;
use App\Identity\Domain\Port\UserRepository;
use App\Shared\Domain\Port\Clock;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Authentifie une requête porteuse de « Authorization: Bearer <jeton> ».
 */
final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private ApiTokenRepository $tokens, private UserRepository $users, private Clock $clock)
    {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokens->byHash(ApiToken::hash($accessToken));
        if (null === $token || !$token->isValidAt($this->clock->now())) {
            throw new BadCredentialsException('Jeton invalide ou expiré.');
        }
        $user = $this->users->byId($token->userId()) ?? throw new UserNotFoundException();

        return new UserBadge($user->email(), static fn (): SecurityUser => SecurityUser::fromDomain($user));
    }
}
