<?php

namespace App\Modules\Users\Domain\ValueObjects;

use InvalidArgumentException;

class LastName
{
    private string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);

        if (mb_strlen($trimmed) < 2) {
            throw new InvalidArgumentException("El apellido debe tener al menos 2 caracteres.");
        }

        if (mb_strlen($trimmed) > 100) {
            throw new InvalidArgumentException("El apellido no puede exceder 100 caracteres.");
        }

        $this->value = $trimmed;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(LastName $other): bool
    {
        return $this->value === $other->getValue();
    }
}
