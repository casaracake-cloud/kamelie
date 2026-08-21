<?php
namespace App\Modules\Production\Domain\Entities;

class ManufacturingOrderComponent
{
    public function __construct(
        private string $id,
        private string $manufacturingOrderId,
        private string $productId,
        private float $quantityRequired,
        private float $quantityConsumed,
        private ?string $reservationId,
        private ?string $usage = null
    ) {}

    public function getId(): string { return $this->id; }
    public function getManufacturingOrderId(): string { return $this->manufacturingOrderId; }
    public function getProductId(): string { return $this->productId; }
    public function getQuantityRequired(): float { return $this->quantityRequired; }
    public function getQuantityConsumed(): float { return $this->quantityConsumed; }
    public function getReservationId(): ?string { return $this->reservationId; }
    public function getUsage(): ?string { return $this->usage; }

    public function setReservationId(string $reservationId): void
    {
        $this->reservationId = $reservationId;
    }

    public function consume(float $quantity): void
    {
        $this->quantityConsumed = $quantity;
    }
}
