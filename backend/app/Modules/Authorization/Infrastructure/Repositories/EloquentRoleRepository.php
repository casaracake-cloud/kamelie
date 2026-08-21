<?php

namespace App\Modules\Authorization\Infrastructure\Repositories;

use App\Modules\Authorization\Domain\Entities\Permission;
use App\Modules\Authorization\Domain\Entities\Role;
use App\Modules\Authorization\Domain\Repositories\RoleRepositoryInterface;
use App\Modules\Authorization\Domain\ValueObjects\PermissionKey;
use App\Modules\Authorization\Domain\ValueObjects\RoleName;
use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Authorization\Infrastructure\Models\RoleModel;

class EloquentRoleRepository implements RoleRepositoryInterface
{
    public function save(Role $role): void
    {
        $model = RoleModel::updateOrCreate(
            ['id' => $role->getId()],
            [
                'name' => $role->getName()->getValue(),
                'description' => $role->getDescription(),
                'company_id' => $role->getCompanyId(),
            ]
        );

        // Sincronizar permisos en la tabla pivote
        $permissionIds = array_map(
            fn (Permission $p) => $p->getId(),
            $role->getPermissions()
        );

        $model->permissions()->sync($permissionIds);
    }

    public function findById(string $id): ?Role
    {
        $model = RoleModel::with('permissions')->find($id);
        return $model ? $this->mapToDomain($model) : null;
    }

    public function findByName(RoleName $name, ?string $companyId = null): ?Role
    {
        $query = RoleModel::with('permissions')
            ->where('name', $name->getValue());

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        } else {
            $query->whereNull('company_id');
        }

        $model = $query->first();
        return $model ? $this->mapToDomain($model) : null;
    }

    /**
     * @return Role[]
     */
    public function findAllByCompany(?string $companyId = null): array
    {
        $query = RoleModel::with('permissions');

        if ($companyId !== null) {
            // Retornar roles de la empresa + roles globales
            $query->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                  ->orWhereNull('company_id');
            });
        } else {
            $query->whereNull('company_id');
        }

        return $query->get()
            ->map(fn (RoleModel $m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(RoleModel $model): Role
    {
        $permissions = $model->permissions->map(
            fn (PermissionModel $pm) => new Permission(
                $pm->id,
                new PermissionKey($pm->key),
                $pm->description
            )
        )->toArray();

        return new Role(
            $model->id,
            new RoleName($model->name),
            $model->description,
            $model->company_id,
            $permissions
        );
    }
}
