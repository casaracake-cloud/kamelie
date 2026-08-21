<?php

namespace App\Modules\Organization\Infrastructure\Repositories;

use App\Modules\Organization\Domain\Entities\PointOfSale;
use App\Modules\Organization\Domain\Repositories\PointOfSaleRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\PointOfSaleName;
use App\Modules\Organization\Infrastructure\Models\PointOfSaleModel;

class EloquentPointOfSaleRepository implements PointOfSaleRepositoryInterface
{
    public function save(PointOfSale $entity): void
    {
        PointOfSaleModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'name' => $entity->getName()->getValue(),
                'branch_id' => $entity->getBranchId()
            ]
        );
    }

    public function findById(string $id): ?PointOfSale
    {
        $model = PointOfSaleModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByBranchId(string $branchId): array
    {
        return PointOfSaleModel::where('branch_id', $branchId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(PointOfSaleModel $model): PointOfSale
    {
        return new PointOfSale(
            $model->id,
            new PointOfSaleName($model->name),
            $model->branch_id
        );
    }
}
