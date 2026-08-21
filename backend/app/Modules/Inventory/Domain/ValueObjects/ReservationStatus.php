<?php

namespace App\Modules\Inventory\Domain\ValueObjects;

use InvalidArgumentException;

class ReservationStatus
{
    public const PENDING = 'Pending';
    public const CONFIRMED = 'Confirmed';
    public const RELEASED = 'Released';
    public const CANCELLED = 'Cancelled';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::PENDING, self::CONFIRMED, self::RELEASED, self::CANCELLED])) {
            throw new InvalidArgumentException("Invalid reservation status: {$value}");
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
