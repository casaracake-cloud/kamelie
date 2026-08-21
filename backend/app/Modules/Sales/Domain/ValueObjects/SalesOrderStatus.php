<?php
namespace App\Modules\Sales\Domain\ValueObjects;

class SalesOrderStatus
{
    public const DRAFT = 'Draft';
    public const CONFIRMED = 'Confirmed';
    public const PARTIALLY_SHIPPED = 'PartiallyShipped';
    public const SHIPPED = 'Shipped';
    public const CANCELLED = 'Cancelled';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::DRAFT, self::CONFIRMED, self::PARTIALLY_SHIPPED, self::SHIPPED, self::CANCELLED])) {
            throw new \InvalidArgumentException("Invalid SO status");
        }
    }
    public function getValue(): string { return $this->value; }
}
