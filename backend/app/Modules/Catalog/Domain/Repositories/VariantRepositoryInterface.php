<?php

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\Variant;

interface VariantRepositoryInterface
{
    public function save(Variant $entity): void;
    public function findById(string $id): ?Variant;
    public function findByProductId(string $productId): array;
}
