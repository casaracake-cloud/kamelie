<?php

namespace App\Modules\Organization\Domain\Repositories;

use App\Modules\Organization\Domain\Entities\Company;
use App\Modules\Organization\Domain\ValueObjects\TaxIdentifier;

interface CompanyRepositoryInterface
{
    public function save(Company $company): void;
    public function findById(string $id): ?Company;
    public function findByTaxIdentifier(TaxIdentifier $taxIdentifier): ?Company;
    public function findAll(): array;
}
