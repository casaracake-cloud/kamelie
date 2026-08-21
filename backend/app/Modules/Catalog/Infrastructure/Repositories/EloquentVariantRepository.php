<?php

namespace App\Modules\Catalog\Infrastructure\Repositories;

use App\Modules\Catalog\Domain\Entities\Variant;
use App\Modules\Catalog\Domain\Repositories\VariantRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\VariantName;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;

class EloquentVariantRepository implements VariantRepositoryInterface
{
    public function save(Variant $entity): void
    {
        VariantModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
'name' => $entity->getName()->getValue(),
                'product_id' => $entity->getProductId(),
                'sku' => $entity->getSku(),
            ]
        );
    }

    public function findById(string $id): ?Variant
    {
        $model = VariantModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByProductId(string $productId): array
    {
        return VariantModel::where('product_id', $productId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(VariantModel $model): Variant
    {
        return new Variant(
            $model->id,
            new VariantName($model->name),
            $model->product_id, $model->sku
        );
    }
}
