<?php

namespace App\Modules\Catalog\Infrastructure\Repositories;

use App\Modules\Catalog\Domain\Entities\Unit;
use App\Modules\Catalog\Domain\Repositories\UnitRepositoryInterface;
use App\Modules\Catalog\Domain\ValueObjects\UnitName;
use App\Modules\Catalog\Infrastructure\Models\UnitModel;

class EloquentUnitRepository implements UnitRepositoryInterface
{
    public function save(Unit $entity): void
    {
        UnitModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
'name' => $entity->getName()->getValue(),
                'company_id' => $entity->getCompanyId(),
                'abbreviation' => $entity->getAbbreviation(),
            ]
        );
    }

    public function findById(string $id): ?Unit
    {
        $model = UnitModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCompanyId(string $companyId): array
    {
        return UnitModel::where('company_id', $companyId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(UnitModel $model): Unit
    {
        return new Unit(
            $model->id,
            new UnitName($model->name),
            $model->company_id, $model->abbreviation
        );
    }
}
