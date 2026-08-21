<?php

namespace App\Modules\Purchasing\Application\UseCases;

use App\Modules\Purchasing\Domain\Entities\PurchaseReceipt;
use App\Modules\Purchasing\Domain\Entities\PurchaseReceiptLine;
use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use App\Modules\Purchasing\Domain\Repositories\PurchaseReceiptRepositoryInterface;
use App\Modules\Purchasing\Domain\ValueObjects\PurchaseReceiptStatus;
use DomainException;
use Illuminate\Support\Str;

class CreatePurchaseReceiptUseCase
{
    public function __construct(
        private PurchaseOrderRepositoryInterface $poRepo,
        private PurchaseReceiptRepositoryInterface $prRepo
    ) {}

    public function execute(string $companyId, string $poId, string $warehouseId, ?string $supplierReferenceDoc, array $linesData): PurchaseReceipt
    {
        $po = $this->poRepo->findById($poId);
        if (!$po) throw new DomainException("Purchase Order not found");

        $id = (string) Str::uuid();
        $number = $this->prRepo->nextNumber($companyId);

        $pr = new PurchaseReceipt(
            $id,
            $companyId,
            $poId,
            $warehouseId,
            $number,
            $supplierReferenceDoc,
            new PurchaseReceiptStatus(PurchaseReceiptStatus::DRAFT)
        );

        foreach ($linesData as $lineData) {
            // Validate variant exists in PO
            $found = false;
            foreach ($po->getLines() as $poLine) {
                if ($poLine->getVariantId() === $lineData['variant_id']) {
                    $found = true;
                    // Pre-validation to prevent creating draft PR with excess
                    if ($poLine->getQuantityReceived() + $lineData['quantity'] > $poLine->getQuantityOrdered()) {
                        throw new DomainException("Over-receipt not allowed for variant {$lineData['variant_id']}. Cannot exceed ordered quantity.");
                    }
                    break;
                }
            }
            if (!$found) throw new DomainException("Variant {$lineData['variant_id']} not part of this PO");

            $pr->addLine(new PurchaseReceiptLine(
                (string) Str::uuid(),
                $lineData['variant_id'],
                $lineData['quantity']
            ));
        }

        $this->prRepo->save($pr);
        return $pr;
    }
}
