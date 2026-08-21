<?php

namespace App\Modules\Organization\Infrastructure\Repositories;

use App\Modules\Organization\Domain\Entities\ProductionCenter;
use App\Modules\Organization\Domain\Repositories\ProductionCenterRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\ProductionCenterName;
use App\Modules\Organization\Infrastructure\Models\ProductionCenterModel;

class EloquentProductionCenterRepository implements ProductionCenterRepositoryInterface
{
    public function save(ProductionCenter $entity): void
    {
        ProductionCenterModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'name' => $entity->getName()->getValue(),
                'branch_id' => $entity->getBranchId()
            ]
        );
    }

    public function findById(string $id): ?ProductionCenter
    {
        $model = ProductionCenterModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByBranchId(string $branchId): array
    {
        return ProductionCenterModel::where('branch_id', $branchId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(ProductionCenterModel $model): ProductionCenter
    {
        return new ProductionCenter(
            $model->id,
            new ProductionCenterName($model->name),
            $model->branch_id
        );
    }
}
