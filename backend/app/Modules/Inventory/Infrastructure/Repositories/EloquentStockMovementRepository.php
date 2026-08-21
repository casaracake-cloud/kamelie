<?php

namespace App\Modules\Inventory\Infrastructure\Repositories;

use App\Modules\Inventory\Domain\Entities\StockMovement;
use App\Modules\Inventory\Domain\Repositories\StockMovementRepositoryInterface;
use App\Modules\Inventory\Infrastructure\Models\StockMovementModel;

class EloquentStockMovementRepository implements StockMovementRepositoryInterface
{
    public function save(StockMovement $entity): void
    {
        StockMovementModel::create([
            'id' => $entity->getId(),
            'warehouse_id' => $entity->getWarehouseId(),
            'variant_id' => $entity->getVariantId(),
            'type' => $entity->getType()->getValue(),
            'quantity' => $entity->getQuantity(),
            'unit_cost' => $entity->getUnitCost(),
            'reference_type' => $entity->getReference() ? $entity->getReference()->getType() : null,
            'reference_id' => $entity->getReference() ? $entity->getReference()->getId() : null,
            'reference_number' => $entity->getReference() ? $entity->getReference()->getNumber() : null,
            'transfer_id' => $entity->getTransferId(),
        ]);
    }

    public function findByWarehouseAndVariant(string $warehouseId, string $variantId): array
    {
        // For querying kardex history
        return [];
    }
}
