<?php
namespace App\Modules\CashManagement\Domain\ValueObjects;

class CashSessionStatus
{
    public const OPEN = 'Open';
    public const CLOSED = 'Closed';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::OPEN, self::CLOSED])) {
            throw new \InvalidArgumentException("Invalid Session status");
        }
    }
    public function getValue(): string { return $this->value; }
}
