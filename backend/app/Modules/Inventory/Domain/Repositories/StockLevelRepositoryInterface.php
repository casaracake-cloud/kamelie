<?php

namespace App\Modules\Inventory\Domain\Repositories;

use App\Modules\Inventory\Domain\Entities\StockLevel;

interface StockLevelRepositoryInterface
{
    public function save(StockLevel $entity): void;
    public function findByWarehouseAndVariant(string $warehouseId, string $variantId): ?StockLevel;
}
