<?php

namespace App\Modules\Catalog\Infrastructure\Repositories;

use App\Modules\Catalog\Domain\Entities\Brand;
use App\Modules\Catalog\Domain\Repositories\BrandRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\BrandName;
use App\Modules\Catalog\Infrastructure\Models\BrandModel;

class EloquentBrandRepository implements BrandRepositoryInterface
{
    public function save(Brand $entity): void
    {
        BrandModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
'name' => $entity->getName()->getValue(),
                'company_id' => $entity->getCompanyId(),
            ]
        );
    }

    public function findById(string $id): ?Brand
    {
        $model = BrandModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCompanyId(string $companyId): array
    {
        return BrandModel::where('company_id', $companyId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(BrandModel $model): Brand
    {
        return new Brand(
            $model->id,
            new BrandName($model->name),
            $model->company_id
        );
    }
}
