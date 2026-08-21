<?php
namespace App\Modules\Sales\Domain\ValueObjects;

class SalesShipmentStatus
{
    public const DRAFT = 'Draft';
    public const CONFIRMED = 'Confirmed';
    public const CANCELLED = 'Cancelled';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::DRAFT, self::CONFIRMED, self::CANCELLED])) {
            throw new \InvalidArgumentException("Invalid Shipment status");
        }
    }
    public function getValue(): string { return $this->value; }
}
