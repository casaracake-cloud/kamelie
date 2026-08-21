<?php
namespace App\Modules\Production\Domain\ValueObjects;

class ManufacturingOrderStatus
{
    public const DRAFT = 'Draft';
    public const CONFIRMED = 'Confirmed';
    public const IN_PROGRESS = 'InProgress';
    public const DONE = 'Done';
    public const CANCELLED = 'Cancelled';

    public function __construct(private string $value)
    {
        if (!in_array($value, [
            self::DRAFT, self::CONFIRMED, self::IN_PROGRESS, self::DONE, self::CANCELLED
        ])) {
            throw new \InvalidArgumentException("Invalid MO status: $value");
        }
    }
    public function getValue(): string { return $this->value; }
}
