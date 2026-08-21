<?php

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\PriceList;

interface PriceListRepositoryInterface
{
    public function save(PriceList $entity): void;
    public function findById(string $id): ?PriceList;
    public function findByCompanyId(string $companyId): array;
}
