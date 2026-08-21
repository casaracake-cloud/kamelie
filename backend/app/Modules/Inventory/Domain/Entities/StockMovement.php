<?php

namespace App\Modules\Inventory\Domain\Entities;

use App\Modules\Inventory\Domain\ValueObjects\MovementType;
use App\Modules\Inventory\Domain\ValueObjects\ContextReference;

// KARDEX (Immutable)
class StockMovement
{
    public function __construct(
        private string $id,
        private string $warehouseId,
        private string $variantId,
        private MovementType $type,
        private float $quantity,
        private float $unitCost,
        private ?ContextReference $reference,
        private ?string $transferId = null
    ) {}

    public function getId(): string { return $this->id; }
    public function getWarehouseId(): string { return $this->warehouseId; }
    public function getVariantId(): string { return $this->variantId; }
    public function getType(): MovementType { return $this->type; }
    public function getQuantity(): float { return $this->quantity; }
    public function getUnitCost(): float { return $this->unitCost; }
    public function getReference(): ?ContextReference { return $this->reference; }
    public function getTransferId(): ?string { return $this->transferId; }
}
