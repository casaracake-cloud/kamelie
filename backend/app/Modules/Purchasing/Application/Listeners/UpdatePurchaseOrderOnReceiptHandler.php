<?php

namespace App\Modules\Purchasing\Application\Listeners;

use App\Modules\Purchasing\Domain\Events\PurchaseReceiptConfirmed;
use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use App\Modules\Purchasing\Domain\Repositories\PurchaseReceiptRepositoryInterface;

class UpdatePurchaseOrderOnReceiptHandler
{
    public function __construct(
        private PurchaseReceiptRepositoryInterface $prRepo,
        private PurchaseOrderRepositoryInterface $poRepo
    ) {}

    public function handle(PurchaseReceiptConfirmed $event): void
    {
        $pr = $this->prRepo->findById($event->id);
        if (!$pr) return;

        $po = $this->poRepo->findById($pr->getPurchaseOrderId());
        if (!$po) return;

        foreach ($pr->getLines() as $prLine) {
            $po->applyReceipt($prLine->getVariantId(), $prLine->getQuantityReceived());
        }

        $this->poRepo->save($po);
    }
}
