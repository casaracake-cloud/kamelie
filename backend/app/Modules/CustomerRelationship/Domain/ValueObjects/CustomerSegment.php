<?php
namespace App\Modules\CustomerRelationship\Domain\ValueObjects;

class CustomerSegment
{
    public const NEW = 'New';
    public const FREQUENT = 'Frequent';
    public const VIP = 'VIP';
    public const INACTIVE = 'Inactive';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::NEW, self::FREQUENT, self::VIP, self::INACTIVE])) {
            throw new \InvalidArgumentException("Invalid Segment: $value");
        }
    }
    public function getValue(): string { return $this->value; }
}
