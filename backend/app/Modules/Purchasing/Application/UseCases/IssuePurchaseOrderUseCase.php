<?php

namespace App\Modules\Purchasing\Application\UseCases;

use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\Event;
use App\Modules\Purchasing\Domain\Events\PurchaseOrderIssued;

class IssuePurchaseOrderUseCase
{
    public function __construct(private PurchaseOrderRepositoryInterface $poRepo) {}

    public function execute(string $poId): void
    {
        $po = $this->poRepo->findById($poId);
        if (!$po) throw new DomainException("Purchase Order not found");

        $po->issue();
        $this->poRepo->save($po);

        Event::dispatch(new PurchaseOrderIssued($poId));
    }
}
