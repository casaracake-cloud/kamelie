<?php

namespace App\Modules\Catalog\Infrastructure\Repositories;

use App\Modules\Catalog\Domain\Entities\PriceList;
use App\Modules\Catalog\Domain\Repositories\PriceListRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\PriceListName;
use App\Modules\Catalog\Infrastructure\Models\PriceListModel;

class EloquentPriceListRepository implements PriceListRepositoryInterface
{
    public function save(PriceList $entity): void
    {
        PriceListModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
'name' => $entity->getName()->getValue(),
                'company_id' => $entity->getCompanyId(),
            ]
        );
    }

    public function findById(string $id): ?PriceList
    {
        $model = PriceListModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCompanyId(string $companyId): array
    {
        return PriceListModel::where('company_id', $companyId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(PriceListModel $model): PriceList
    {
        return new PriceList(
            $model->id,
            new PriceListName($model->name),
            $model->company_id
        );
    }
}
