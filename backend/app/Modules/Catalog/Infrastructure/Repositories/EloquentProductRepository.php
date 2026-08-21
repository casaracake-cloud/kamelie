<?php

namespace App\Modules\Catalog\Infrastructure\Repositories;

use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Repositories\ProductRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\ProductName;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function save(Product $entity): void
    {
        ProductModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
'name' => $entity->getName()->getValue(),
                'company_id' => $entity->getCompanyId(),
                'category_id' => $entity->getCategoryId(),
                'brand_id' => $entity->getBrandId(),
                'base_unit_id' => $entity->getBaseUnitId(),
                'type' => $entity->getType(),
            ]
        );
    }

    public function findById(string $id): ?Product
    {
        $model = ProductModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCompanyId(string $companyId): array
    {
        return ProductModel::where('company_id', $companyId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(ProductModel $model): Product
    {
        return new Product(
            $model->id,
            new ProductName($model->name),
            $model->company_id, $model->category_id, $model->brand_id, $model->base_unit_id, $model->type
        );
    }
}
