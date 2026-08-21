<?php

namespace App\Modules\Sales\Infrastructure\Repositories;

use App\Modules\Sales\Domain\Entities\SalesOrder;
use App\Modules\Sales\Domain\Entities\SalesOrderLine;
use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Sales\Domain\ValueObjects\SalesOrderStatus;
use App\Modules\Sales\Infrastructure\Models\SalesOrderModel;

class EloquentSalesOrderRepository implements SalesOrderRepositoryInterface
{
    public function save(SalesOrder $so): void
    {
        $soModel = SalesOrderModel::updateOrCreate(
            ['id' => $so->getId()],
            [
                'company_id' => $so->getCompanyId(),
                'customer_id' => $so->getCustomerId(),
                'number' => $so->getNumber(),
                'status' => $so->getStatus()->getValue(),
                'currency' => $so->getCurrency(),
                'total_amount' => $so->getTotalAmount()
            ]
        );

        $soModel->lines()->delete();

        foreach ($so->getLines() as $line) {
            $soModel->lines()->create([
                'id' => $line->getId(),
                'variant_id' => $line->getVariantId(),
                'quantity_ordered' => $line->getQuantityOrdered(),
                'unit_price' => $line->getUnitPrice(),
                'quantity_shipped' => $line->getQuantityShipped(),
                'reservation_id' => $line->getReservationId()
            ]);
        }
    }

    public function findById(string $id): ?SalesOrder
    {
        $soModel = SalesOrderModel::with('lines')->find($id);
        if (!$soModel) return null;

        $so = new SalesOrder(
            $soModel->id,
            $soModel->company_id,
            $soModel->customer_id,
            $soModel->number,
            new SalesOrderStatus($soModel->status),
            $soModel->currency,
            (float) $soModel->total_amount
        );

        foreach ($soModel->lines as $lineModel) {
            $line = new SalesOrderLine(
                $lineModel->id,
                $lineModel->variant_id,
                (float) $lineModel->quantity_ordered,
                (float) $lineModel->unit_price,
                (float) $lineModel->quantity_shipped,
                $lineModel->reservation_id
            );
            $so->addLine($line);
        }

        return $so;
    }

    public function nextNumber(string $companyId): string
    {
        $latest = SalesOrderModel::where('company_id', $companyId)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$latest) return 'SO-000001';

        $number = (int) str_replace('SO-', '', $latest->number);
        return 'SO-' . str_pad((string)($number + 1), 6, '0', STR_PAD_LEFT);
    }
}
