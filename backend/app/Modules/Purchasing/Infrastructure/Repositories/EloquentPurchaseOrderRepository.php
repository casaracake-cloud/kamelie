<?php

namespace App\Modules\Purchasing\Infrastructure\Repositories;

use App\Modules\Purchasing\Domain\Entities\PurchaseOrder;
use App\Modules\Purchasing\Domain\Entities\PurchaseOrderLine;
use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use App\Modules\Purchasing\Domain\ValueObjects\PurchaseOrderStatus;
use App\Modules\Purchasing\Infrastructure\Models\PurchaseOrderModel;
use App\Modules\Purchasing\Infrastructure\Models\PurchaseOrderLineModel;

class EloquentPurchaseOrderRepository implements PurchaseOrderRepositoryInterface
{
    public function save(PurchaseOrder $po): void
    {
        PurchaseOrderModel::updateOrCreate(
            ['id' => $po->getId()],
            [
                'company_id' => $po->getCompanyId(),
                'supplier_id' => $po->getSupplierId(),
                'number' => $po->getNumber(),
                'status' => $po->getStatus()->getValue(),
                'currency' => $po->getCurrency(),
                'total_amount' => $po->getTotalAmount()
            ]
        );

        // Lines sync
        $existingLinesIds = PurchaseOrderLineModel::where('purchase_order_id', $po->getId())->pluck('id')->toArray();
        $newLinesIds = [];

        foreach ($po->getLines() as $line) {
            $newLinesIds[] = $line->getId();
            PurchaseOrderLineModel::updateOrCreate(
                ['id' => $line->getId()],
                [
                    'purchase_order_id' => $po->getId(),
                    'variant_id' => $line->getVariantId(),
                    'quantity_ordered' => $line->getQuantityOrdered(),
                    'unit_price' => $line->getUnitPrice(),
                    'quantity_received' => $line->getQuantityReceived()
                ]
            );
        }

        // Remove deleted lines
        $toDelete = array_diff($existingLinesIds, $newLinesIds);
        if (!empty($toDelete)) {
            PurchaseOrderLineModel::whereIn('id', $toDelete)->delete();
        }
    }

    public function findById(string $id): ?PurchaseOrder
    {
        $model = PurchaseOrderModel::with('lines')->find($id);
        if (!$model) return null;

        $po = new PurchaseOrder(
            $model->id,
            $model->company_id,
            $model->supplier_id,
            $model->number,
            new PurchaseOrderStatus($model->status),
            $model->currency,
            (float) $model->total_amount
        );

        foreach ($model->lines as $lineModel) {
            $po->addLine(new PurchaseOrderLine(
                $lineModel->id,
                $lineModel->variant_id,
                (float) $lineModel->quantity_ordered,
                (float) $lineModel->unit_price,
                (float) $lineModel->quantity_received
            ));
        }

        return $po;
    }

    public function nextNumber(string $companyId): string
    {
        $count = PurchaseOrderModel::where('company_id', $companyId)->count();
        return 'PO-' . str_pad((string)($count + 1), 6, '0', STR_PAD_LEFT);
    }
}
