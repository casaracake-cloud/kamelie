<?php

namespace App\Modules\Suppliers\Infrastructure\Repositories;

use App\Modules\Suppliers\Domain\Entities\Supplier;
use App\Modules\Suppliers\Domain\Repositories\SupplierRepositoryInterface;
use App\Modules\Suppliers\Domain\ValueObjects\SupplierName;
use App\Modules\Suppliers\Domain\ValueObjects\SupplierStatus;
use App\Modules\Suppliers\Infrastructure\Models\SupplierModel;

class EloquentSupplierRepository implements SupplierRepositoryInterface
{
    public function save(Supplier $entity): void
    {
        SupplierModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'company_id' => $entity->getCompanyId(),
                'code' => $entity->getCode(),
                'name' => $entity->getName()->getValue(),
                'tax_id' => $entity->getTaxId(),
                'status' => $entity->getStatus()->getValue(),
                'created_by' => $entity->getCreatedBy(),
                'updated_by' => $entity->getUpdatedBy(),
                'deleted_by' => $entity->getDeletedBy(),
            ]
        );
    }

    public function findById(string $id): ?Supplier
    {
        $model = SupplierModel::find($id);
        if (!$model) return null;
        return new Supplier($model->id, $model->company_id, $model->code, new SupplierName($model->name), $model->tax_id, new SupplierStatus($model->status), $model->created_by, $model->updated_by, $model->deleted_by);
    }

    public function countByCompany(string $companyId): int
    {
        return SupplierModel::where('company_id', $companyId)->count();
    }
}
