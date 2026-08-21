<?php

namespace App\Modules\Organization\Domain\Repositories;

use App\Modules\Organization\Domain\Entities\Warehouse;

interface WarehouseRepositoryInterface
{
    public function save(Warehouse $entity): void;
    public function findById(string $id): ?Warehouse;
    public function findByBranchId(string $branchId): array;
}
