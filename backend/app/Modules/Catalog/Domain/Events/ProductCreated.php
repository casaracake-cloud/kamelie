<?php

namespace App\Modules\Catalog\Domain\Events;

class ProductCreated
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $companyId, public readonly string $categoryId, public readonly string $brandId, public readonly string $baseUnitId, public readonly string $type
    ) {}
}
