<?php

namespace App\Modules\Inventory\Domain\Entities;

use InvalidArgumentException;
use DomainException;

class StockLevel
{
    public function __construct(
        private string $id,
        private string $warehouseId,
        private string $variantId,
        private float $quantityOnHand,
        private float $quantityReserved,
        private float $averageUnitCost
    ) {}

    public function getId(): string { return $this->id; }
    public function getWarehouseId(): string { return $this->warehouseId; }
    public function getVariantId(): string { return $this->variantId; }
    public function getQuantityOnHand(): float { return $this->quantityOnHand; }
    public function getQuantityReserved(): float { return $this->quantityReserved; }
    public function getAvailableQuantity(): float { return $this->quantityOnHand - $this->quantityReserved; }
    public function getAverageUnitCost(): float { return $this->averageUnitCost; }

    public function receive(float $quantity, float $newUnitCost): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be positive for receipt');
        }
        
        // Calculate weighted average cost
        $totalCurrentValue = $this->quantityOnHand * $this->averageUnitCost;
        $totalNewValue = $quantity * $newUnitCost;
        $newTotalQuantity = $this->quantityOnHand + $quantity;
        
        $this->averageUnitCost = ($totalCurrentValue + $totalNewValue) / $newTotalQuantity;
        $this->quantityOnHand += $quantity;
    }

    public function issue(float $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be positive for issue');
        }
        if ($this->getAvailableQuantity() < $quantity) {
            throw new DomainException('Insufficient available stock (Negative stock not allowed)');
        }
        $this->quantityOnHand -= $quantity;
    }

    public function reserve(float $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be positive for reservation');
        }
        if ($this->getAvailableQuantity() < $quantity) {
            throw new DomainException('Insufficient available stock to reserve');
        }
        $this->quantityReserved += $quantity;
    }

    public function releaseReservation(float $quantity): void
    {
        if ($this->quantityReserved < $quantity) {
            throw new DomainException('Cannot release more than reserved');
        }
        $this->quantityReserved -= $quantity;
    }
}
