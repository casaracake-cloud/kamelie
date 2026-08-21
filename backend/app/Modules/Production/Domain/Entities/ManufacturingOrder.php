<?php
namespace App\Modules\Production\Domain\Entities;

use App\Modules\Production\Domain\ValueObjects\ManufacturingOrderStatus;
use DateTimeImmutable;
use DomainException;

class ManufacturingOrder
{
    /** @var ManufacturingOrderComponent[] */
    private array $components = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $bomId,
        private string $productId,
        private int $bomVersion,
        private float $plannedQuantity,
        private float $actualQuantity,
        private float $scrapQuantity,
        private DateTimeImmutable $scheduledDate,
        private ManufacturingOrderStatus $status,
        private ?string $notes
    ) {}

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getBomId(): string { return $this->bomId; }
    public function getProductId(): string { return $this->productId; }
    public function getBomVersion(): int { return $this->bomVersion; }
    public function getPlannedQuantity(): float { return $this->plannedQuantity; }
    public function getActualQuantity(): float { return $this->actualQuantity; }
    public function getScrapQuantity(): float { return $this->scrapQuantity; }
    public function getScheduledDate(): DateTimeImmutable { return $this->scheduledDate; }
    public function getStatus(): ManufacturingOrderStatus { return $this->status; }
    public function getNotes(): ?string { return $this->notes; }
    public function getComponents(): array { return $this->components; }

    public function loadComponents(array $components): void
    {
        $this->components = $components;
    }

    public function addComponent(ManufacturingOrderComponent $component): void
    {
        $this->components[] = $component;
    }

    public function confirm(): void
    {
        if ($this->status->getValue() !== ManufacturingOrderStatus::DRAFT) {
            throw new DomainException("Only draft MOs can be confirmed.");
        }
        $this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::CONFIRMED);
    }

    public function start(): void
    {
        if ($this->status->getValue() !== ManufacturingOrderStatus::CONFIRMED) {
            throw new DomainException("Only confirmed MOs can be started.");
        }
        $this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::IN_PROGRESS);
    }

    public function complete(float $actualQuantity, float $scrapQuantity): void
    {
        if ($this->status->getValue() !== ManufacturingOrderStatus::IN_PROGRESS) {
            throw new DomainException("Only in-progress MOs can be completed.");
        }
        $this->actualQuantity = $actualQuantity;
        $this->scrapQuantity = $scrapQuantity;
        $this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::DONE);
    }

    public function cancel(): void
    {
        if (in_array($this->status->getValue(), [ManufacturingOrderStatus::DONE, ManufacturingOrderStatus::CANCELLED])) {
            throw new DomainException("Cannot cancel a completed or already cancelled MO.");
        }
        $this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::CANCELLED);
    }
}
