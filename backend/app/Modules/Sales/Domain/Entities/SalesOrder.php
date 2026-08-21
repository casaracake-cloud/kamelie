<?php
namespace App\Modules\Sales\Domain\Entities;

use App\Modules\Sales\Domain\ValueObjects\SalesOrderStatus;

class SalesOrder
{
    /** @var SalesOrderLine[] */
    private array $lines = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $customerId,
        private string $number,
        private SalesOrderStatus $status,
        private string $currency,
        private float $totalAmount
    ) {}

    public function addLine(SalesOrderLine $line): void { $this->lines[] = $line; }
    public function getLines(): array { return $this->lines; }

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getCustomerId(): string { return $this->customerId; }
    public function getNumber(): string { return $this->number; }
    public function getStatus(): SalesOrderStatus { return $this->status; }
    public function getCurrency(): string { return $this->currency; }
    public function getTotalAmount(): float { return $this->totalAmount; }

    public function confirm(): void
    {
        if ($this->status->getValue() !== SalesOrderStatus::DRAFT) throw new \DomainException("Only draft SOs can be confirmed");
        $this->status = new SalesOrderStatus(SalesOrderStatus::CONFIRMED);
    }

    public function cancel(): void
    {
        if (!in_array($this->status->getValue(), [SalesOrderStatus::DRAFT, SalesOrderStatus::CONFIRMED])) {
            throw new \DomainException("Cannot cancel SO with shipments");
        }
        $this->status = new SalesOrderStatus(SalesOrderStatus::CANCELLED);
    }

    public function applyShipment(string $variantId, float $qty): void
    {
        foreach ($this->lines as $line) {
            if ($line->getVariantId() === $variantId) {
                $line->ship($qty);
                $this->recalculateStatus();
                return;
            }
        }
        throw new \DomainException("Variant {$variantId} not found in SO lines");
    }

    private function recalculateStatus(): void
    {
        $allFullyShipped = true;
        foreach ($this->lines as $line) {
            if ($line->getQuantityShipped() < $line->getQuantityOrdered()) {
                $allFullyShipped = false;
            }
        }
        if ($allFullyShipped) {
            $this->status = new SalesOrderStatus(SalesOrderStatus::SHIPPED);
        } else {
            $this->status = new SalesOrderStatus(SalesOrderStatus::PARTIALLY_SHIPPED);
        }
    }
}
