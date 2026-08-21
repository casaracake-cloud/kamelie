<?php

namespace App\Modules\Organization\Domain\Repositories;

use App\Modules\Organization\Domain\Entities\ProductionCenter;

interface ProductionCenterRepositoryInterface
{
    public function save(ProductionCenter $entity): void;
    public function findById(string $id): ?ProductionCenter;
    public function findByBranchId(string $branchId): array;
}
