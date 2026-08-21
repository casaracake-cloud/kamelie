<?php
namespace App\Modules\Production\Domain\ValueObjects;

class BomStatus
{
    public const DRAFT = 'Draft';
    public const ACTIVE = 'Active';
    public const ARCHIVED = 'Archived';

    public function __construct(private string $value)
    {
        if (!in_array($value, [self::DRAFT, self::ACTIVE, self::ARCHIVED])) {
            throw new \InvalidArgumentException("Invalid BoM status");
        }
    }
    public function getValue(): string { return $this->value; }
}
