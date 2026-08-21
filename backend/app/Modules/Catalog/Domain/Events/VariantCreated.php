<?php

namespace App\Modules\Catalog\Domain\Events;

class VariantCreated
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $productId, public readonly string $sku
    ) {}
}
