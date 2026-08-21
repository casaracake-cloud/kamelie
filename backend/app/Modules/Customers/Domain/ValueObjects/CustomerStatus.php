<?php

namespace App\Modules\Customers\Domain\ValueObjects;

class CustomerStatus
{
    public const ACTIVE = 'Active';
    public const INACTIVE = 'Inactive';
    public const SUSPENDED = 'Suspended';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::ACTIVE, self::INACTIVE, self::SUSPENDED])) {
            throw new \InvalidArgumentException('Invalid status');
        }
    }
    public function getValue(): string { return $this->value; }
}
