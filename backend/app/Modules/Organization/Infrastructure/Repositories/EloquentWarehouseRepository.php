<?php

namespace App\Modules\Organization\Infrastructure\Repositories;

use App\Modules\Organization\Domain\Entities\Warehouse;
use App\Modules\Organization\Domain\Repositories\WarehouseRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\WarehouseName;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;

class EloquentWarehouseRepository implements WarehouseRepositoryInterface
{
    public function save(Warehouse $entity): void
    {
        WarehouseModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'name' => $entity->getName()->getValue(),
                'branch_id' => $entity->getBranchId()
            ]
        );
    }

    public function findById(string $id): ?Warehouse
    {
        $model = WarehouseModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByBranchId(string $branchId): array
    {
        return WarehouseModel::where('branch_id', $branchId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(WarehouseModel $model): Warehouse
    {
        return new Warehouse(
            $model->id,
            new WarehouseName($model->name),
            $model->branch_id
        );
    }
}
