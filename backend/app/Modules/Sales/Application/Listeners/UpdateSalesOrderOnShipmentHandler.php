<?php

namespace App\Modules\Sales\Application\Listeners;

use App\Modules\Sales\Domain\Events\SalesShipmentConfirmed;
use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Sales\Domain\Repositories\SalesShipmentRepositoryInterface;

class UpdateSalesOrderOnShipmentHandler
{
    public function __construct(
        private SalesShipmentRepositoryInterface $shRepo,
        private SalesOrderRepositoryInterface $soRepo
    ) {}

    public function handle(SalesShipmentConfirmed $event): void
    {
        $sh = $this->shRepo->findById($event->id);
        if (!$sh) return;

        $so = $this->soRepo->findById($sh->getSalesOrderId());
        if (!$so) return;

        foreach ($sh->getLines() as $shLine) {
            $so->applyShipment($shLine->getVariantId(), $shLine->getQuantityShipped());
        }

        $this->soRepo->save($so);
    }
}
