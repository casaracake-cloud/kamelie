<?php

namespace App\Modules\Catalog\Application\UseCases;

use App\Modules\Catalog\Domain\Entities\Unit;
use App\Modules\Catalog\Domain\Repositories\UnitRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\UnitName;
use Illuminate\Support\Str;

class CreateUnitUseCase
{
    public function __construct(
        private UnitRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $companyId, string $abbreviation): Unit
    {
        $entity = Unit::create(
            Str::uuid()->toString(),
            new UnitName($name),
            $companyId, $abbreviation
        );
        $this->repository->save($entity);
        return $entity;
    }
}
