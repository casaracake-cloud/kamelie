<?php
namespace App\Modules\Purchasing\Domain\Entities;

class PurchaseOrderLine
{
    public function __construct(
        private string $id,
        private string $variantId,
        private float $quantityOrdered,
        private float $unitPrice,
        private float $quantityReceived = 0
    ) {}

    public function getId(): string { return $this->id; }
    public function getVariantId(): string { return $this->variantId; }
    public function getQuantityOrdered(): float { return $this->quantityOrdered; }
    public function getUnitPrice(): float { return $this->unitPrice; }
    public function getQuantityReceived(): float { return $this->quantityReceived; }

    public function receive(float $qty): void
    {
        if ($this->quantityReceived + $qty > $this->quantityOrdered) {
            throw new \DomainException("Cannot receive more than ordered (Over-receipt not allowed)");
        }
        $this->quantityReceived += $qty;
    }
}
