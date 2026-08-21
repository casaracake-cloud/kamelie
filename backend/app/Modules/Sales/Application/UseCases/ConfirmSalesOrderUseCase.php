<?php

namespace App\Modules\Sales\Application\UseCases;

use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Inventory\Application\UseCases\ReserveStockUseCase;
use DomainException;
use Illuminate\Support\Facades\Event;
use App\Modules\Sales\Domain\Events\SalesOrderConfirmed;

class ConfirmSalesOrderUseCase
{
    public function __construct(
        private SalesOrderRepositoryInterface $soRepo,
        private ReserveStockUseCase $reserveUseCase
    ) {}

    public function execute(string $soId, string $warehouseId): void
    {
        $so = $this->soRepo->findById($soId);
        if (!$so) throw new DomainException("Sales Order not found");

        $so->confirm(); // validates it's Draft

        // Reserve stock for all lines. If any fails, the whole transaction should rollback.
        foreach ($so->getLines() as $line) {
            $reservationId = $this->reserveUseCase->execute(
                $warehouseId,
                $line->getVariantId(),
                $line->getQuantityOrdered(),
                'SALES_ORDER',
                $so->getId(),
                $so->getNumber()
            );
            $line->setReservationId($reservationId);
        }

        $this->soRepo->save($so);
        Event::dispatch(new SalesOrderConfirmed($so->getId()));
    }
}
