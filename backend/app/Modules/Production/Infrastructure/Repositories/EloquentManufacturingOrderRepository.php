<?php

namespace App\Modules\Production\Infrastructure\Repositories;

use App\Modules\Production\Domain\Entities\ManufacturingOrder;
use App\Modules\Production\Domain\Entities\ManufacturingOrderComponent;
use App\Modules\Production\Domain\Repositories\ManufacturingOrderRepositoryInterface;
use App\Modules\Production\Domain\ValueObjects\ManufacturingOrderStatus;
use App\Modules\Production\Infrastructure\Models\ManufacturingOrderModel;
use DateTimeImmutable;

class EloquentManufacturingOrderRepository implements ManufacturingOrderRepositoryInterface
{
    public function save(ManufacturingOrder $mo): void
    {
        $model = ManufacturingOrderModel::updateOrCreate(
            ['id' => $mo->getId()],
            [
                'company_id' => $mo->getCompanyId(),
                'bom_id' => $mo->getBomId(),
                'product_id' => $mo->getProductId(),
                'bom_version' => $mo->getBomVersion(),
                'planned_quantity' => $mo->getPlannedQuantity(),
                'actual_quantity' => $mo->getActualQuantity(),
                'scrap_quantity' => $mo->getScrapQuantity(),
                'scheduled_date' => $mo->getScheduledDate()->format('Y-m-d H:i:s'),
                'status' => $mo->getStatus()->getValue(),
                'notes' => $mo->getNotes()
            ]
        );

        foreach ($mo->getComponents() as $comp) {
            $model->components()->updateOrCreate(
                ['id' => $comp->getId()],
                [
                    'product_id' => $comp->getProductId(),
                    'quantity_required' => $comp->getQuantityRequired(),
                    'quantity_consumed' => $comp->getQuantityConsumed(),
                    'usage' => $comp->getUsage(),
                    'reservation_id' => $comp->getReservationId()
                ]
            );
        }
    }

    public function findById(string $id): ?ManufacturingOrder
    {
        $model = ManufacturingOrderModel::with('components')->find($id);
        if (!$model) return null;

        $mo = new ManufacturingOrder(
            $model->id,
            $model->company_id,
            $model->bom_id,
            $model->product_id,
            $model->bom_version,
            (float) $model->planned_quantity,
            (float) $model->actual_quantity,
            (float) $model->scrap_quantity,
            new DateTimeImmutable($model->scheduled_date->format('Y-m-d H:i:s')),
            new ManufacturingOrderStatus($model->status),
            $model->notes
        );

        $components = [];
        foreach ($model->components as $cModel) {
            $components[] = new ManufacturingOrderComponent(
                $cModel->id,
                $cModel->manufacturing_order_id,
                $cModel->product_id,
                (float) $cModel->quantity_required,
                (float) $cModel->quantity_consumed,
                $cModel->reservation_id,
                $cModel->usage
            );
        }
        $mo->loadComponents($components);

        return $mo;
    }
}
