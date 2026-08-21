<?php

namespace App\Modules\Organization\Domain\Repositories;

use App\Modules\Organization\Domain\Entities\Branch;

interface BranchRepositoryInterface
{
    public function save(Branch $entity): void;
    public function findById(string $id): ?Branch;
    public function findByCompanyId(string $companyId): array;
}
