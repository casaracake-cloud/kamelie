<?php

namespace App\Modules\Inventory\Application\UseCases;

use App\Modules\Inventory\Domain\Entities\StockReservation;
use App\Modules\Inventory\Domain\ValueObjects\ReservationStatus;
use App\Modules\Inventory\Domain\ValueObjects\ContextReference;
use App\Modules\Inventory\Domain\Repositories\StockReservationRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use Illuminate\Support\Str;
use DomainException;

class ReserveStockUseCase
{
    public function __construct(
        private StockReservationRepositoryInterface $reservationRepo,
        private StockLevelRepositoryInterface $levelRepo
    ) {}

    public function execute(string $warehouseId, string $variantId, float $quantity, string $refType, string $refId, string $refNumber): string
    {
        $reference = new ContextReference($refType, $refId, $refNumber);
        
        $level = $this->levelRepo->findByWarehouseAndVariant($warehouseId, $variantId);
        if (!$level) {
            throw new DomainException("No stock available to reserve.");
        }

        $level->reserve($quantity);
        $this->levelRepo->save($level);

        $reservationId = (string) Str::uuid();
        $reservation = new StockReservation(
            $reservationId,
            $warehouseId,
            $variantId,
            $quantity,
            $reference,
            new ReservationStatus(ReservationStatus::PENDING)
        );
        $this->reservationRepo->save($reservation);
        
        return $reservationId;
    }
}
