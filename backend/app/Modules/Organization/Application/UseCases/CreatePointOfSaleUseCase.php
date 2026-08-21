<?php

namespace App\Modules\Organization\Application\UseCases;

use App\Modules\Organization\Domain\Entities\PointOfSale;
use App\Modules\Organization\Domain\Repositories\PointOfSaleRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\PointOfSaleName;
use Illuminate\Support\Str;

class CreatePointOfSaleUseCase
{
    public function __construct(
        private PointOfSaleRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $branchId): PointOfSale
    {
        $entity = PointOfSale::create(
            Str::uuid()->toString(),
            new PointOfSaleName($name),
            $branchId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
