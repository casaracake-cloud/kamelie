<?php

namespace App\Modules\Suppliers\Domain\Repositories;

use App\Modules\Suppliers\Domain\Entities\Supplier;

interface SupplierRepositoryInterface
{
    public function save(Supplier $entity): void;
    public function findById(string $id): ?Supplier;
    public function countByCompany(string $companyId): int;
}
