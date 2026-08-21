<?php

namespace App\Modules\Organization\Infrastructure\Repositories;

use App\Modules\Organization\Domain\Entities\CashRegister;
use App\Modules\Organization\Domain\Repositories\CashRegisterRepositoryInterface;
use App\Modules\Organization\Domain\ValueObjects\CashRegisterName;
use App\Modules\Organization\Infrastructure\Models\CashRegisterModel;

class EloquentCashRegisterRepository implements CashRegisterRepositoryInterface
{
    public function save(CashRegister $entity): void
    {
        CashRegisterModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'name' => $entity->getName()->getValue(),
                'point_of_sale_id' => $entity->getPointOfSaleId()
            ]
        );
    }

    public function findById(string $id): ?CashRegister
    {
        $model = CashRegisterModel::find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByPointOfSaleId(string $pointOfSaleId): array
    {
        return CashRegisterModel::where('point_of_sale_id', $pointOfSaleId)
            ->get()
            ->map(fn ($m) => $this->mapToDomain($m))
            ->toArray();
    }

    private function mapToDomain(CashRegisterModel $model): CashRegister
    {
        return new CashRegister(
            $model->id,
            new CashRegisterName($model->name),
            $model->point_of_sale_id
        );
    }
}
