<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Entities\Warehouse;
use App\Modules\Organization\Domain\Repositories\WarehouseRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\WarehouseName;
use Illuminate\Support\Str;

class CreateWarehouseUseCase
{
    public function __construct(
        private WarehouseRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $branchId): Warehouse
    {
        $entity = Warehouse::create(
            Str::uuid()->toString(),
            new WarehouseName($name),
            $branchId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
