<?php

namespace App\Modules\Inventory\Infrastructure\Repositories;

use App\Modules\Inventory\Domain\Entities\StockReservation;
use App\Modules\Inventory\Domain\Repositories\StockReservationRepositoryInterface;
use App\Modules\Inventory\Infrastructure\Models\StockReservationModel;
use App\Modules\Inventory\Domain\ValueObjects\ReservationStatus;
use App\Modules\Inventory\Domain\ValueObjects\ContextReference;

class EloquentStockReservationRepository implements StockReservationRepositoryInterface
{
    public function save(StockReservation $entity): void
    {
        StockReservationModel::updateOrCreate(
            ['id' => $entity->getId()],
            [
                'warehouse_id' => $entity->getWarehouseId(),
                'variant_id' => $entity->getVariantId(),
                'quantity' => $entity->getQuantity(),
                'reference_type' => $entity->getReference()->getType(),
                'reference_id' => $entity->getReference()->getId(),
                'reference_number' => $entity->getReference()->getNumber(),
                'status' => $entity->getStatus()->getValue()
            ]
        );
    }

    public function findById(string $id): ?StockReservation
    {
        $model = StockReservationModel::find($id);
        if (!$model) return null;

        return new StockReservation(
            $model->id,
            $model->warehouse_id,
            $model->variant_id,
            (float) $model->quantity,
            new ContextReference($model->reference_type, $model->reference_id, $model->reference_number),
            new ReservationStatus($model->status)
        );
    }
}
