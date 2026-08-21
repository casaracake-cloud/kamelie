<?php

namespace App\Modules\Users\Application\UseCases;

use App\Modules\Users\Domain\Repositories\UserRepositoryInterface;
use DomainException;

class ChangeUserRoleUseCase
{
    private UserRepositoryInterface $repository;

    public function __construct(UserRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(string $userId, string $newRoleId): void
    {
        $user = $this->repository->findById($userId);
        
        if (!$user) {
            throw new DomainException("Usuario no encontrado.");
        }

        $user->changeRole($newRoleId);

        $this->repository->save($user);

        // Opcional: event(new UserRoleChanged(...))
    }
}
