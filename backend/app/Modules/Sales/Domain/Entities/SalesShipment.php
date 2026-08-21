<?php
namespace App\Modules\Sales\Domain\Entities;

use App\Modules\Sales\Domain\ValueObjects\SalesShipmentStatus;

class SalesShipment
{
    /** @var SalesShipmentLine[] */
    private array $lines = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $salesOrderId,
        private string $warehouseId,
        private string $number,
        private SalesShipmentStatus $status
    ) {}

    public function addLine(SalesShipmentLine $line): void { $this->lines[] = $line; }
    public function getLines(): array { return $this->lines; }

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getSalesOrderId(): string { return $this->salesOrderId; }
    public function getWarehouseId(): string { return $this->warehouseId; }
    public function getNumber(): string { return $this->number; }
    public function getStatus(): SalesShipmentStatus { return $this->status; }

    public function confirm(): void
    {
        if ($this->status->getValue() !== SalesShipmentStatus::DRAFT) {
            throw new \DomainException("Shipment is already confirmed or cancelled");
        }
        $this->status = new SalesShipmentStatus(SalesShipmentStatus::CONFIRMED);
    }
}
