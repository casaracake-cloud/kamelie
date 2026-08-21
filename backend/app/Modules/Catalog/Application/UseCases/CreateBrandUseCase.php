<?php

namespace App\Modules\Catalog\Application\UseCases;

use App\Modules\Catalog\Domain\Entities\Brand;
use App\Modules\Catalog\Domain\Repositories\BrandRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\BrandName;
use Illuminate\Support\Str;

class CreateBrandUseCase
{
    public function __construct(
        private BrandRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $companyId): Brand
    {
        $entity = Brand::create(
            Str::uuid()->toString(),
            new BrandName($name),
            $companyId
        );
        $this->repository->save($entity);
        return $entity;
    }
}
