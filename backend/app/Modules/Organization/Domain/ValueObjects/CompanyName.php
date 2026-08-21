<?php

namespace App\Modules\Organization\Domain\ValueObjects;

use InvalidArgumentException;

class CompanyName
{
    private string $name;

    public function __construct(string $name)
    {
        $trimmed = trim($name);

        if (mb_strlen($trimmed) < 2) {
            throw new InvalidArgumentException("El nombre de la empresa debe tener al menos 2 caracteres.");
        }

        if (mb_strlen($trimmed) > 255) {
            throw new InvalidArgumentException("El nombre de la empresa no puede exceder 255 caracteres.");
        }

        $this->name = $trimmed;
    }

    public function getValue(): string
    {
        return $this->name;
    }

    public function equals(CompanyName $other): bool
    {
        return $this->name === $other->getValue();
    }
}
