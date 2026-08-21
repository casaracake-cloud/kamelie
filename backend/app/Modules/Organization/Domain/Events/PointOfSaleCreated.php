<?php

namespace App\Modules\Organization\Domain\Events;

class PointOfSaleCreated
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $branchId
    ) {}
}
