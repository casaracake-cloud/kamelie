<?php

namespace App\Modules\Purchasing\Application\UseCases;

use App\Modules\Purchasing\Domain\Entities\PurchaseOrder;
use App\Modules\Purchasing\Domain\Entities\PurchaseOrderLine;
use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use App\Modules\Purchasing\Domain\ValueObjects\PurchaseOrderStatus;
use Illuminate\Support\Str;

class CreatePurchaseOrderUseCase
{
    public function __construct(private PurchaseOrderRepositoryInterface $poRepo) {}

    public function execute(string $companyId, string $supplierId, string $currency, array $linesData): PurchaseOrder
    {
        $id = (string) Str::uuid();
        $number = $this->poRepo->nextNumber($companyId);
        
        $totalAmount = 0;
        foreach ($linesData as $lineData) {
            $totalAmount += $lineData['quantity'] * $lineData['unit_price'];
        }

        $po = new PurchaseOrder(
            $id,
            $companyId,
            $supplierId,
            $number,
            new PurchaseOrderStatus(PurchaseOrderStatus::DRAFT),
            $currency,
            $totalAmount
        );

        foreach ($linesData as $lineData) {
            $po->addLine(new PurchaseOrderLine(
                (string) Str::uuid(),
                $lineData['variant_id'],
                $lineData['quantity'],
                $lineData['unit_price']
            ));
        }

        $this->poRepo->save($po);
        return $po;
    }
}
