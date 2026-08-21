<?php

namespace App\Modules\Inventory\Infrastructure\Repositories;

use App\Modules\Inventory\Domain\Entities\StockLevel;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use App\Modules\Inventory\Infrastructure\Models\StockLevelModel;
use Illuminate\Support\Str;

class EloquentStockLevelRepository implements StockLevelRepositoryInterface
{
    public function save(StockLevel $entity): void
    {
        StockLevelModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'warehouse_id' => $entity->getWarehouseId(),
                'variant_id' => $entity->getVariantId(),
                'quantity_on_hand' => $entity->getQuantityOnHand(),
                'quantity_reserved' => $entity->getQuantityReserved(),
                'average_unit_cost' => $entity->getAverageUnitCost(),
            ]
        );
    }

    public function findByWarehouseAndVariant(string $warehouseId, string $variantId): ?StockLevel
    {
        $model = StockLevelModel::where('warehouse_id', $warehouseId)
            ->where('variant_id', $variantId)
            ->first();

        if (!$model) {
            return null;
        }

        return new StockLevel(
            $model->id,
            $model->warehouse_id,
            $model->variant_id,
            (float) $model->quantity_on_hand,
            (float) $model->quantity_reserved,
            (float) $model->average_unit_cost
        );
    }
}
