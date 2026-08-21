<?php

namespace App\Modules\Authorization\Domain\ValueObjects;

use InvalidArgumentException;

class RoleName
{
    private string $name;

    public function __construct(string $name)
    {
        $trimmed = trim($name);

        if (mb_strlen($trimmed) < 2) {
            throw new InvalidArgumentException("El nombre del rol debe tener al menos 2 caracteres.");
        }

        if (mb_strlen($trimmed) > 100) {
            throw new InvalidArgumentException("El nombre del rol no puede exceder 100 caracteres.");
        }

        $this->name = $trimmed;
    }

    public function getValue(): string
    {
        return $this->name;
    }

    public function equals(RoleName $other): bool
    {
        return $this->name === $other->getValue();
    }
}
