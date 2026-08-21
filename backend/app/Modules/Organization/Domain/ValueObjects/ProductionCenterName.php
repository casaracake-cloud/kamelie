<?php

namespace App\Modules\Organization\Domain\ValueObjects;

use InvalidArgumentException;

class ProductionCenterName
{
    private string $value;

    public function __construct(string $value)
    {
        $value = trim($value);
        if (strlen($value) < 2) {
            throw new InvalidArgumentException('El nombre debe tener al menos 2 caracteres.');
        }
        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
