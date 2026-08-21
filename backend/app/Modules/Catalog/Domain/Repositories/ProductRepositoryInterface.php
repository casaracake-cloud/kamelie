<?php

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\Product;

interface ProductRepositoryInterface
{
    public function save(Product $entity): void;
    public function findById(string $id): ?Product;
    public function findByCompanyId(string $companyId): array;
}
