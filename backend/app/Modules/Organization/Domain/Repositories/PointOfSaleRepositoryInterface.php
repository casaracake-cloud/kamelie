<?php

namespace App\Modules\Organization\Domain\Repositories;

use App\Modules\Organization\Domain\Entities\PointOfSale;

interface PointOfSaleRepositoryInterface
{
    public function save(PointOfSale $entity): void;
    public function findById(string $id): ?PointOfSale;
    public function findByBranchId(string $branchId): array;
}
