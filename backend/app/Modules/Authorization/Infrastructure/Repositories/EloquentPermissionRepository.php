<?php

namespace App\Modules\Authorization\Infrastructure\Repositories;

use App\Modules\Authorization\Domain\Entities\Permission;
use App\Modules\Authorization\Domain\Repositories\PermissionRepositoryInterface;
use App\Modules\Authorization\Domain\ValueObjects\PermissionKey;
use App\Modules\Authorization\Infrastructure\Models\PermissionModel;

class EloquentPermissionRepository implements PermissionRepositoryInterface
{
    public function save(Permission $permission): void
    {
        PermissionModel::updateOrCreate(
            ['id' => $permission->getId()],
            [
                'key' => $permission->getKey()->getValue(),
                'description' => $permission->getDescription(),
                'module' => $permission->getKey()->getModule(),
            ]
        );
    }

    public function findById(string $id): ?Permission
    {
        $model = PermissionModel::find($id);
        return $model ? $this->mapToDomain($model) : null;
    }

    public function findByKey(PermissionKey $key): ?Permission
    {
        $model = PermissionModel::where('key', $key->getValue())->first();
        return $model ? $this->mapToDomain($model) : null;
    }

    /**
     * @return Permission[]
     */
    public function findAll(): array
    {
        return PermissionModel::all()
            ->map(fn (PermissionModel $m) => $this->mapToDomain($m))
            ->toArray();
    }

    /**
     * @param string[] $ids
     * @return Permission[]
     */
    public function findByIds(array $ids): array
    {
        return PermissionModel::whereIn('id', $ids)
            ->get()
            ->map(fn (PermissionModel $m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(PermissionModel $model): Permission
    {
        return new Permission(
            $model->id,
            new PermissionKey($model->key),
            $model->description
        );
    }
}
