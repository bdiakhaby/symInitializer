<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

use App\Identity\Application\Port\PasswordHasher;
use App\Identity\Domain\Exception\EmailAlreadyUsed;
use App\Identity\Domain\Exception\WeakPassword;
use App\Identity\Domain\Model\Email;
use App\Identity\Domain\Model\User;
use App\Identity\Domain\Port\UserRepository;
use App\Shared\Application\Port\AuditTrail;
use App\Shared\Application\Port\IdGenerator;
use Psr\Clock\ClockInterface;

final readonly class RegisterUserHandler
{
    public const int MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private UserRepository $users,
        private PasswordHasher $hasher,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(RegisterUser $command): string
    {
        $email = new Email($command->email);
        if (mb_strlen($command->plainPassword) < self::MIN_PASSWORD_LENGTH) {
            throw new WeakPassword();
        }
        if (null !== $this->users->byEmail($email)) {
            throw new EmailAlreadyUsed();
        }

        $user = User::register($this->ids->next(), $email, $this->hasher->hash($command->plainPassword), $this->clock->now());
        if ($command->admin) {
            $user->grantAdmin();
        }
        $this->users->save($user);
        $this->audit->record($user->id(), 'identity.user_registered', ['admin' => $command->admin]);

        return $user->id();
    }
}
