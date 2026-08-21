<?php

namespace App\Modules\Sales\Infrastructure\Repositories;

use App\Modules\Sales\Domain\Entities\SalesShipment;
use App\Modules\Sales\Domain\Entities\SalesShipmentLine;
use App\Modules\Sales\Domain\Repositories\SalesShipmentRepositoryInterface;
use App\Modules\Sales\Domain\ValueObjects\SalesShipmentStatus;
use App\Modules\Sales\Infrastructure\Models\SalesShipmentModel;

class EloquentSalesShipmentRepository implements SalesShipmentRepositoryInterface
{
    public function save(SalesShipment $sh): void
    {
        $shModel = SalesShipmentModel::updateOrCreate(
            ['id' => $sh->getId()],
            [
                'company_id' => $sh->getCompanyId(),
                'sales_order_id' => $sh->getSalesOrderId(),
                'warehouse_id' => $sh->getWarehouseId(),
                'number' => $sh->getNumber(),
                'status' => $sh->getStatus()->getValue()
            ]
        );

        $shModel->lines()->delete();

        foreach ($sh->getLines() as $line) {
            $shModel->lines()->create([
                'id' => $line->getId(),
                'variant_id' => $line->getVariantId(),
                'quantity_shipped' => $line->getQuantityShipped()
            ]);
        }
    }

    public function findById(string $id): ?SalesShipment
    {
        $shModel = SalesShipmentModel::with('lines')->find($id);
        if (!$shModel) return null;

        $sh = new SalesShipment(
            $shModel->id,
            $shModel->company_id,
            $shModel->sales_order_id,
            $shModel->warehouse_id,
            $shModel->number,
            new SalesShipmentStatus($shModel->status)
        );

        foreach ($shModel->lines as $lineModel) {
            $sh->addLine(new SalesShipmentLine(
                $lineModel->id,
                $lineModel->variant_id,
                (float) $lineModel->quantity_shipped
            ));
        }

        return $sh;
    }

    public function nextNumber(string $companyId): string
    {
        $latest = SalesShipmentModel::where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$latest) return 'SH-000001';

        $number = (int) str_replace('SH-', '', $latest->number);
        return 'SH-' . str_pad((string)($number + 1), 6, '0', STR_PAD_LEFT);
    }
}
