<?php

declare(strict_types=1);

namespace App\Identity\Application\Query;

use App\Identity\Domain\Port\UserRepository;

final readonly class ListUsersHandler
{
    public function __construct(private UserRepository $users)
    {
    }

    /**
     * @return list<UserView>
     */
    public function __invoke(): array
    {
        return array_map(UserView::from(...), $this->users->all());
    }
}
