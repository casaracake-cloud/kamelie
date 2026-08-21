<?php
namespace App\Modules\Purchasing\Domain\ValueObjects;

class PurchaseOrderStatus
{
    public const DRAFT = 'Draft';
    public const ISSUED = 'Issued';
    public const PARTIALLY_RECEIVED = 'PartiallyReceived';
    public const COMPLETED = 'Completed';
    public const CANCELLED = 'Cancelled';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::DRAFT, self::ISSUED, self::PARTIALLY_RECEIVED, self::COMPLETED, self::CANCELLED])) {
            throw new \InvalidArgumentException("Invalid PO status");
        }
    }
    public function getValue(): string { return $this->value; }
}
