<?php

namespace App\Modules\Purchasing\Infrastructure\Repositories;

use App\Modules\Purchasing\Domain\Entities\PurchaseReceipt;
use App\Modules\Purchasing\Domain\Entities\PurchaseReceiptLine;
use App\Modules\Purchasing\Domain\Repositories\PurchaseReceiptRepositoryInterface;
use App\Modules\Purchasing\Domain\ValueObjects\PurchaseReceiptStatus;
use App\Modules\Purchasing\Infrastructure\Models\PurchaseReceiptModel;
use App\Modules\Purchasing\Infrastructure\Models\PurchaseReceiptLineModel;

class EloquentPurchaseReceiptRepository implements PurchaseReceiptRepositoryInterface
{
    public function save(PurchaseReceipt $pr): void
    {
        PurchaseReceiptModel::updateOrCreate(
            ['id' => $pr->getId()],
            [
                'company_id' => $pr->getCompanyId(),
                'purchase_order_id' => $pr->getPurchaseOrderId(),
                'warehouse_id' => $pr->getWarehouseId(),
                'number' => $pr->getNumber(),
                'supplier_reference_doc' => $pr->getSupplierReferenceDoc(),
                'status' => $pr->getStatus()->getValue()
            ]
        );

        foreach ($pr->getLines() as $line) {
            PurchaseReceiptLineModel::updateOrCreate(
                ['id' => $line->getId()],
                [
                    'purchase_receipt_id' => $pr->getId(),
                    'variant_id' => $line->getVariantId(),
                    'quantity_received' => $line->getQuantityReceived()
                ]
            );
        }
    }

    public function findById(string $id): ?PurchaseReceipt
    {
        $model = PurchaseReceiptModel::with('lines')->find($id);
        if (!$model) return null;

        $pr = new PurchaseReceipt(
            $model->id,
            $model->company_id,
            $model->purchase_order_id,
            $model->warehouse_id,
            $model->number,
            $model->supplier_reference_doc,
            new PurchaseReceiptStatus($model->status)
        );

        foreach ($model->lines as $lineModel) {
            $pr->addLine(new PurchaseReceiptLine(
                $lineModel->id,
                $lineModel->variant_id,
                (float) $lineModel->quantity_received
            ));
        }

        return $pr;
    }

    public function nextNumber(string $companyId): string
    {
        $count = PurchaseReceiptModel::where('company_id', $companyId)->count();
        return 'PR-' . str_pad((string)($count + 1), 6, '0', STR_PAD_LEFT);
    }
}
