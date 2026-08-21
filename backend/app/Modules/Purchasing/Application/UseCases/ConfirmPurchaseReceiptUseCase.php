<?php

namespace App\Modules\Purchasing\Application\UseCases;

use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use App\Modules\Purchasing\Domain\Repositories\PurchaseReceiptRepositoryInterface;
use App\Modules\Purchasing\Domain\Events\PurchaseReceiptConfirmed;
use App\Modules\Inventory\Application\UseCases\ReceiveStockUseCase;
use DomainException;
use Illuminate\Support\Facades\Event;

class ConfirmPurchaseReceiptUseCase
{
    public function __construct(
        private PurchaseReceiptRepositoryInterface $prRepo,
        private PurchaseOrderRepositoryInterface $poRepo,
        private ReceiveStockUseCase $receiveStockUseCase
    ) {}

    public function execute(string $prId): void
    {
        $pr = $this->prRepo->findById($prId);
        if (!$pr) throw new DomainException("Purchase Receipt not found");

        $po = $this->poRepo->findById($pr->getPurchaseOrderId());
        if (!$po) throw new DomainException("Associated Purchase Order not found");

        // Validate over-receipt atomically
        foreach ($pr->getLines() as $prLine) {
            $poLineFound = false;
            foreach ($po->getLines() as $poLine) {
                if ($poLine->getVariantId() === $prLine->getVariantId()) {
                    $poLineFound = true;
                    if ($poLine->getQuantityReceived() + $prLine->getQuantityReceived() > $poLine->getQuantityOrdered()) {
                        throw new DomainException("Over-receipt not allowed for variant {$prLine->getVariantId()} during confirmation.");
                    }
                    
                    // Trigger Inventory Receive
                    $this->receiveStockUseCase->execute(
                        $pr->getWarehouseId(),
                        $prLine->getVariantId(),
                        $prLine->getQuantityReceived(),
                        $poLine->getUnitPrice(), // Get unit cost from PO line
                        'PURCHASE_RECEIPT',
                        'PurchaseReceipt',
                        $pr->getId(),
                        $pr->getNumber()
                    );
                    break;
                }
            }
            if (!$poLineFound) throw new DomainException("Variant {$prLine->getVariantId()} not found in PO");
        }

        $pr->confirm();
        $this->prRepo->save($pr);

        Event::dispatch(new PurchaseReceiptConfirmed($pr->getId()));
    }
}
