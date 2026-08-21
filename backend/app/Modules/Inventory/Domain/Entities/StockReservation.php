<?php

namespace App\Modules\Inventory\Domain\Entities;

use App\Modules\Inventory\Domain\ValueObjects\ReservationStatus;
use App\Modules\Inventory\Domain\ValueObjects\ContextReference;

class StockReservation
{
    public function __construct(
        private string $id,
        private string $warehouseId,
        private string $variantId,
        private float $quantity,
        private ContextReference $reference,
        private ReservationStatus $status
    ) {}

    public function getId(): string { return $this->id; }
    public function getWarehouseId(): string { return $this->warehouseId; }
    public function getVariantId(): string { return $this->variantId; }
    public function getQuantity(): float { return $this->quantity; }
    public function getReference(): ContextReference { return $this->reference; }
    public function getStatus(): ReservationStatus { return $this->status; }

    public function confirm(): void { $this->status = new ReservationStatus(ReservationStatus::CONFIRMED); }
    public function release(): void { $this->status = new ReservationStatus(ReservationStatus::RELEASED); }
    public function cancel(): void { $this->status = new ReservationStatus(ReservationStatus::CANCELLED); }
}
