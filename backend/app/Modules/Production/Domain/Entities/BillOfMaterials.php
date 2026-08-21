<?php
namespace App\Modules\Production\Domain\Entities;

use App\Modules\Production\Domain\ValueObjects\BomStatus;
use DomainException;

class BillOfMaterials
{
    /** @var BomComponent[] */
    private array $components = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $productId,
        private string $reference,
        private int $version,
        private float $baseQuantity,
        private BomStatus $status
    ) {}

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getProductId(): string { return $this->productId; }
    public function getReference(): string { return $this->reference; }
    public function getVersion(): int { return $this->version; }
    public function getBaseQuantity(): float { return $this->baseQuantity; }
    public function getStatus(): BomStatus { return $this->status; }
    public function getComponents(): array { return $this->components; }

    public function loadComponents(array $components): void
    {
        $this->components = $components;
    }

    public function addComponent(BomComponent $component): void
    {
        $this->components[] = $component;
    }

    public function activate(): void
    {
        $this->status = new BomStatus(BomStatus::ACTIVE);
    }

    public function archive(): void
    {
        $this->status = new BomStatus(BomStatus::ARCHIVED);
    }
}
