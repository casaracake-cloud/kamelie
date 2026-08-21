<?php

namespace App\Modules\Authorization\Application\UseCases;

use App\Modules\Authorization\Domain\Repositories\PermissionRepositoryInterface;

class ListPermissionsUseCase
{
    private PermissionRepositoryInterface $repository;

    public function __construct(PermissionRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return \App\Modules\Authorization\Domain\Entities\Permission[]
     */
    public function execute(): array
    {
        return $this->repository->findAll();
    }
}
