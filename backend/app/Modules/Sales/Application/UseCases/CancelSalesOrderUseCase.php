<?php

namespace App\Modules\Sales\Application\UseCases;

use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Inventory\Application\UseCases\ReleaseStockReservationUseCase;
use DomainException;
use Illuminate\Support\Facades\Event;
use App\Modules\Sales\Domain\Events\SalesOrderCancelled;

class CancelSalesOrderUseCase
{
    public function __construct(
        private SalesOrderRepositoryInterface $soRepo,
        private ReleaseStockReservationUseCase $releaseUseCase
    ) {}

    public function execute(string $soId): void
    {
        $so = $this->soRepo->findById($soId);
        if (!$so) throw new DomainException("Sales Order not found");

        $so->cancel();

        // Release reservations if any
        foreach ($so->getLines() as $line) {
            if ($line->getReservationId()) {
                $this->releaseUseCase->execute($line->getReservationId());
            }
        }

        $this->soRepo->save($so);
        Event::dispatch(new SalesOrderCancelled($so->getId()));
    }
}
