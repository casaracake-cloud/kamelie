<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Entities\ProductionCenter;
use App\Modules\Organization\Domain\Repositories\ProductionCenterRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\ProductionCenterName;
use Illuminate\Support\Str;

class CreateProductionCenterUseCase
{
    public function __construct(
        private ProductionCenterRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $branchId): ProductionCenter
    {
        $entity = ProductionCenter::create(
            Str::uuid()->toString(),
            new ProductionCenterName($name),
            $branchId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
