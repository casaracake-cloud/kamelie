<?php
namespace App\Modules\Sales\Domain\Entities;

class SalesOrderLine
{
    public function __construct(
        private string $id,
        private string $variantId,
        private float $quantityOrdered,
        private float $unitPrice,
        private float $quantityShipped = 0,
        private ?string $reservationId = null
    ) {}

    public function getId(): string { return $this->id; }
    public function getVariantId(): string { return $this->variantId; }
    public function getQuantityOrdered(): float { return $this->quantityOrdered; }
    public function getUnitPrice(): float { return $this->unitPrice; }
    public function getQuantityShipped(): float { return $this->quantityShipped; }
    public function getReservationId(): ?string { return $this->reservationId; }
    
    public function setReservationId(string $reservationId): void {
        $this->reservationId = $reservationId;
    }

    public function ship(float $qty): void
    {
        if ($this->quantityShipped + $qty > $this->quantityOrdered) {
            throw new \DomainException("Cannot ship more than ordered");
        }
        $this->quantityShipped += $qty;
    }
}
