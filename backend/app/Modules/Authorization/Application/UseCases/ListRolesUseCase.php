<?php

namespace App\Modules\Authorization\Application\UseCases;

use App\Modules\Authorization\Domain\Repositories\RoleRepositoryInterface;
use App\Modules\Authorization\Domain\Repositories\PermissionRepositoryInterface;

class ListRolesUseCase
{
    private RoleRepositoryInterface $roleRepository;

    public function __construct(RoleRepositoryInterface $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    /**
     * @return \App\Modules\Authorization\Domain\Entities\Role[]
     */
    public function execute(?string $companyId = null): array
    {
        return $this->roleRepository->findAllByCompany($companyId);
    }
}
