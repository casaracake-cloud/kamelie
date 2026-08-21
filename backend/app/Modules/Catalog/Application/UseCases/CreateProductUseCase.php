<?php

namespace App\Modules\Catalog\Application\UseCases;

use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Repositories\ProductRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\ProductName;
use Illuminate\Support\Str;

class CreateProductUseCase
{
    public function __construct(
        private ProductRepositoryInterface $repository
    ) {}

    public function execute(string $name, string $companyId, string $categoryId, string $brandId, string $baseUnitId, string $type): Product
    {
        $entity = Product::create(
            Str::uuid()->toString(),
            new ProductName($name),
            $companyId, $categoryId, $brandId, $baseUnitId, $type
        );
        $this->repository->save($entity);
        return $entity;
    }
}
