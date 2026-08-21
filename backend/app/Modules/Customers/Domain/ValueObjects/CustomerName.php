<?php

namespace App\Modules\Customers\Domain\ValueObjects;

class CustomerName
{
    public function __construct(private string $value) {}
    public function getValue(): string { return $this->value; }
}
