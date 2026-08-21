<?php

namespace App\Modules\Catalog\Domain\ValueObjects;

use InvalidArgumentException;

class PriceListName
{
    private string $value;

    public function __construct(string $value)
    {
        $value = trim($value);
        if (strlen($value) < 1) {
            throw new InvalidArgumentException('El nombre no puede estar vacío.');
        }
        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
