<?php

namespace App\Modules\Catalog\Domain\Repositories;

use App\Modules\Catalog\Domain\Entities\Unit;

interface UnitRepositoryInterface
{
    public function save(Unit $entity): void;
    public function findById(string $id): ?Unit;
    public function findByCompanyId(string $companyId): array;
}
