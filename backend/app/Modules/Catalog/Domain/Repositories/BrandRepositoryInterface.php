<?php

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\Brand;

interface BrandRepositoryInterface
{
    public function save(Brand $entity): void;
    public function findById(string $id): ?Brand;
    public function findByCompanyId(string $companyId): array;
}
