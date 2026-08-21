<?php

namespace App\Modules\Authorization\Domain\Repositories;

use App\Modules\Authorization\Domain\Entities\Role;
use App\Modules\Authorization\Domain\ValueObjects\RoleName;

interface RoleRepositoryInterface
{
    public function save(Role $role): void;
    public function findById(string $id): ?Role;
    public function findByName(RoleName $name, ?string $companyId = null): ?Role;
    public function findAllByCompany(?string $companyId = null): array;
}
