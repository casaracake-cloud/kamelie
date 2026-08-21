<?php
namespace App\Modules\Production\Domain\Entities;

class BomComponent
{
    public function __construct(
        private string $id,
        private string $bomId,
        private string $productId,
        private float $quantity,
        private ?string $usage = null
    ) {}

    public function getId(): string { return $this->id; }
    public function getBomId(): string { return $this->bomId; }
    public function getProductId(): string { return $this->productId; }
    public function getQuantity(): float { return $this->quantity; }
    public function getUsage(): ?string { return $this->usage; }
}
