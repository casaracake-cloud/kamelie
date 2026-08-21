<?php
namespace App\Modules\Sales\Domain\Entities;

class SalesShipmentLine
{
    public function __construct(
        private string $id,
        private string $variantId,
        private float $quantityShipped
    ) {}

    public function getId(): string { return $this->id; }
    public function getVariantId(): string { return $this->variantId; }
    public function getQuantityShipped(): float { return $this->quantityShipped; }
}
