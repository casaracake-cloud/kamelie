<?php

namespace App\Modules\Inventory\Domain\Repositories;

use App\Modules\Inventory\Domain\Entities\StockMovement;

interface StockMovementRepositoryInterface
{
    public function save(StockMovement $entity): void;
    public function findByWarehouseAndVariant(string $warehouseId, string $variantId): array;
}
