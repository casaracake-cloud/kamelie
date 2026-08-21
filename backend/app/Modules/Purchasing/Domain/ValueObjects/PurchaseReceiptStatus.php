<?php
namespace App\Modules\Purchasing\Domain\ValueObjects;

class PurchaseReceiptStatus
{
    public const DRAFT = 'Draft';
    public const CONFIRMED = 'Confirmed';
    public const CANCELLED = 'Cancelled';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::DRAFT, self::CONFIRMED, self::CANCELLED])) {
            throw new \InvalidArgumentException("Invalid PR status");
        }
    }
    public function getValue(): string { return $this->value; }
}
