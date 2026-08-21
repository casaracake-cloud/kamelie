<?php

namespace App\Modules\Customers\Domain\Repositories;

use App\Modules\Customers\Domain\Entities\Customer;

interface CustomerRepositoryInterface
{
    public function save(Customer $entity): void;
    public function findById(string $id): ?Customer;
    public function countByCompany(string $companyId): int;
}
