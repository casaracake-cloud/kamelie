<?php

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\Category;

interface CategoryRepositoryInterface
{
    public function save(Category $entity): void;
    public function findById(string $id): ?Category;
    public function findByCompanyId(string $companyId): array;
}
