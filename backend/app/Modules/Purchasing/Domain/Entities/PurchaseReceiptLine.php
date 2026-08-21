<?php
namespace App\Modules\Purchasing\Domain\Entities;

class PurchaseReceiptLine
{
    public function __construct(
        private string $id,
        private string $variantId,
        private float $quantityReceived
    ) {}

    public function getId(): string { return $this->id; }
    public function getVariantId(): string { return $this->variantId; }
    public function getQuantityReceived(): float { return $this->quantityReceived; }
}
