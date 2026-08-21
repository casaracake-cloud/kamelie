<?php

namespace App\Modules\Catalog\Domain\Events;

class CategoryCreated
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $companyId
    ) {}
}
