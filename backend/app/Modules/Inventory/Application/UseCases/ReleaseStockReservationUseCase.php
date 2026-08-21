<?php

namespace App\Modules\Inventory\Application\UseCases;

use App\Modules\Inventory\Domain\Repositories\StockReservationRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use DomainException;

class ReleaseStockReservationUseCase
{
    public function __construct(
        private StockReservationRepositoryInterface $reservationRepo,
        private StockLevelRepositoryInterface $levelRepo
    ) {}

    public function execute(string $reservationId): void
    {
        $reservation = $this->reservationRepo->findById($reservationId);
        if (!$reservation) {
            throw new DomainException("Reservation not found.");
        }

        if ($reservation->getStatus()->getValue() !== 'Pending') {
            throw new DomainException("Only pending reservations can be released.");
        }

        $level = $this->levelRepo->findByWarehouseAndVariant($reservation->getWarehouseId(), $reservation->getVariantId());
        if (!$level) {
            throw new DomainException("Stock level not found for release.");
        }

        $level->releaseReservation($reservation->getQuantity());
        $reservation->release();

        $this->levelRepo->save($level);
        $this->reservationRepo->save($reservation);
    }
}
