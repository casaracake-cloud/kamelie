<?php

namespace App\Modules\Suppliers\Domain\ValueObjects;

class SupplierName
{
    public function __construct(private string $value) {}
    public function getValue(): string { return $this->value; }
}
