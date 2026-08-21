<?php
namespace App\Modules\Purchasing\Domain\Entities;

use App\Modules\Purchasing\Domain\ValueObjects\PurchaseOrderStatus;

class PurchaseOrder
{
    /** @var PurchaseOrderLine[] */
    private array $lines = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $supplierId,
        private string $number,
        private PurchaseOrderStatus $status,
        private string $currency,
        private float $totalAmount
    ) {}

    public function addLine(PurchaseOrderLine $line): void { $this->lines[] = $line; }
    public function getLines(): array { return $this->lines; }

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getSupplierId(): string { return $this->supplierId; }
    public function getNumber(): string { return $this->number; }
    public function getStatus(): PurchaseOrderStatus { return $this->status; }
    public function getCurrency(): string { return $this->currency; }
    public function getTotalAmount(): float { return $this->totalAmount; }

    public function issue(): void
    {
        if ($this->status->getValue() !== PurchaseOrderStatus::DRAFT) throw new \DomainException("Only draft POs can be issued");
        $this->status = new PurchaseOrderStatus(PurchaseOrderStatus::ISSUED);
    }

    public function cancel(): void
    {
        if (!in_array($this->status->getValue(), [PurchaseOrderStatus::DRAFT, PurchaseOrderStatus::ISSUED])) {
            throw new \DomainException("Cannot cancel PO with receipts");
        }
        $this->status = new PurchaseOrderStatus(PurchaseOrderStatus::CANCELLED);
    }

    public function applyReceipt(string $variantId, float $qty): void
    {
        foreach ($this->lines as $line) {
            if ($line->getVariantId() === $variantId) {
                $line->receive($qty);
                $this->recalculateStatus();
                return;
            }
        }
        throw new \DomainException("Variant {$variantId} not found in PO lines");
    }

    private function recalculateStatus(): void
    {
        $allFullyReceived = true;
        foreach ($this->lines as $line) {
            if ($line->getQuantityReceived() < $line->getQuantityOrdered()) {
                $allFullyReceived = false;
            }
        }
        if ($allFullyReceived) {
            $this->status = new PurchaseOrderStatus(PurchaseOrderStatus::COMPLETED);
        } else {
            $this->status = new PurchaseOrderStatus(PurchaseOrderStatus::PARTIALLY_RECEIVED);
        }
    }
}
