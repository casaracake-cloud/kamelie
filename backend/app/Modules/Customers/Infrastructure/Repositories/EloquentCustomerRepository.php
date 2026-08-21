<?php

namespace App\Modules\Customers\Infrastructure\Repositories;

use App\Modules\Customers\Domain\Entities\Customer;
use App\Modules\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Modules\Customers\Domain\ValueObjects\CustomerName;
use App\Modules\Customers\Domain\ValueObjects\CustomerStatus;
use App\Modules\Customers\Infrastructure\Models\CustomerModel;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function save(Customer $entity): void
    {
        CustomerModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'company_id' => $entity->getCompanyId(),
                'code' => $entity->getCode(),
                'name' => $entity->getName()->getValue(),
                'tax_id' => $entity->getTaxId(),
                'email' => $entity->getEmail(),
                'phone' => $entity->getPhone(),
                'address' => $entity->getAddress(),
                'type' => $entity->getType(),
                'status' => $entity->getStatus()->getValue(),
                'created_by' => $entity->getCreatedBy(),
                'updated_by' => $entity->getUpdatedBy(),
                'deleted_by' => $entity->getDeletedBy(),
            ]
        );
    }

    public function findById(string $id): ?Customer
    {
        $model = CustomerModel::find($id);
        if (!$model) return null;
        return new Customer(
            $model->id, $model->company_id, $model->code,
            new CustomerName($model->name), $model->tax_id,
            new CustomerStatus($model->status),
            $model->email, $model->phone, $model->address,
            $model->type ?? 'Individual',
            $model->created_by, $model->updated_by, $model->deleted_by
        );
    }

    public function countByCompany(string $companyId): int
    {
        return CustomerModel::where('company_id', $companyId)->count();
    }
}
