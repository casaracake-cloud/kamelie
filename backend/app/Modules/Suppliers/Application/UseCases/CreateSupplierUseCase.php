<?php

namespace App\Modules\Suppliers\Application\UseCases;

use App\Modules\Suppliers\Domain\Entities\Supplier;
use App\Modules\Suppliers\Domain\Repositories\SupplierRepositoryInterface;
use Illuminate\Support\Str;

class CreateSupplierUseCase
{
    public function __construct(private SupplierRepositoryInterface $repository) {}

    public function execute(string $companyId, string $name, string $taxId, ?string $createdBy = null): Supplier
    {
        $count = $this->repository->countByCompany($companyId);
        $prefix = 'Supplier' === 'Customer' ? 'CUS' : 'SUP';
        $code = $prefix . '-' . str_pad((string)($count + 1), 6, '0', STR_PAD_LEFT);

        $entity = Supplier::create(Str::uuid()->toString(), $companyId, $code, $name, $taxId, $createdBy ?? Str::uuid()->toString());
        $this->repository->save($entity);
        return $entity;
    }
}
