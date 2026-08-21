<?php

namespace App\Modules\Authorization\Domain\Repositories;

use App\Modules\Authorization\Domain\Entities\Permission;
use App\Modules\Authorization\Domain\ValueObjects\PermissionKey;

interface PermissionRepositoryInterface
{
    public function save(Permission $permission): void;
    public function findById(string $id): ?Permission;
    public function findByKey(PermissionKey $key): ?Permission;
    public function findAll(): array;
    public function findByIds(array $ids): array;
}
