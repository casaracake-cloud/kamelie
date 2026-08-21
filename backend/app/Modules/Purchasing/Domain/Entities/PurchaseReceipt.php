<?php
namespace App\Modules\Purchasing\Domain\Entities;

use App\Modules\Purchasing\Domain\ValueObjects\PurchaseReceiptStatus;

class PurchaseReceipt
{
    /** @var PurchaseReceiptLine[] */
    private array $lines = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $purchaseOrderId,
        private string $warehouseId,
        private string $number,
        private ?string $supplierReferenceDoc,
        private PurchaseReceiptStatus $status
    ) {}

    public function addLine(PurchaseReceiptLine $line): void { $this->lines[] = $line; }
    public function getLines(): array { return $this->lines; }

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getPurchaseOrderId(): string { return $this->purchaseOrderId; }
    public function getWarehouseId(): string { return $this->warehouseId; }
    public function getNumber(): string { return $this->number; }
    public function getSupplierReferenceDoc(): ?string { return $this->supplierReferenceDoc; }
    public function getStatus(): PurchaseReceiptStatus { return $this->status; }

    public function confirm(): void
    {
        if ($this->status->getValue() !== PurchaseReceiptStatus::DRAFT) {
            throw new \DomainException("Receipt is already confirmed or cancelled");
        }
        $this->status = new PurchaseReceiptStatus(PurchaseReceiptStatus::CONFIRMED);
    }
}
