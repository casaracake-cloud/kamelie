<?php

namespace App\Modules\Users\Application\UseCases;

use App\Modules\Users\Domain\Repositories\UserRepositoryInterface;
use App\Modules\Users\Domain\Entities\User;

class ListUsersUseCase
{
    private UserRepositoryInterface $repository;

    public function __construct(UserRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return User[]
     */
    public function execute(string $companyId): array
    {
        return $this->repository->findAllByCompany($companyId);
    }
}
