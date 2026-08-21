<?php

namespace App\Modules\Inventory\Application\UseCases;

use App\Modules\Inventory\Domain\Repositories\StockReservationRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use DomainException;
use App\Modules\Inventory\Domain\ValueObjects\MovementType;

class ConfirmStockReservationUseCase
{
    public function __construct(
        private StockReservationRepositoryInterface $reservationRepo,
        private StockLevelRepositoryInterface $levelRepo,
        private IssueStockUseCase $issueUseCase
    ) {}

    /**
     * Consume a reservation and return the unit cost used for the issue.
     *
     * A production order may finish short of its planned quantity.  Releasing the
     * complete reservation first and issuing only the consumed amount keeps the
     * remaining material available without ever creating a negative balance.
     */
    public function execute(
        string $reservationId,
        ?float $quantityToIssue = null,
        string $movementType = MovementType::SALE_ISSUE
    ): float
    {
        $reservation = $this->reservationRepo->findById($reservationId);
        if (!$reservation) {
            throw new DomainException("Reservation not found.");
        }

        if ($reservation->getStatus()->getValue() !== 'Pending') {
            throw new DomainException("Only pending reservations can be confirmed.");
        }

        $level = $this->levelRepo->findByWarehouseAndVariant($reservation->getWarehouseId(), $reservation->getVariantId());
        if (!$level) {
            throw new DomainException("Stock level not found for confirm.");
        }

        $quantityToIssue ??= $reservation->getQuantity();
        if ($quantityToIssue < 0 || $quantityToIssue > $reservation->getQuantity()) {
            throw new DomainException('The quantity to issue must be between zero and the reserved quantity.');
        }

        // Release the complete reservation. The amount actually used is issued
        // below; any remainder becomes available again.
        $level->releaseReservation($reservation->getQuantity());
        $this->levelRepo->save($level);

        $unitCost = $level->getAverageUnitCost();
        if ($quantityToIssue > 0) {
            $this->issueUseCase->execute(
                $reservation->getWarehouseId(),
                $reservation->getVariantId(),
                $quantityToIssue,
                $movementType,
                $reservation->getReference()->getType(),
                $reservation->getReference()->getId(),
                $reservation->getReference()->getNumber()
            );
        }

        $reservation->confirm();
        $this->reservationRepo->save($reservation);

        return $unitCost;
    }
}
