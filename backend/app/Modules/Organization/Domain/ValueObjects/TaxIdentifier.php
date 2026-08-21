<?php

namespace App\Modules\Organization\Domain\ValueObjects;

use InvalidArgumentException;

class TaxIdentifier
{
    private string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException("El identificador fiscal no puede estar vacío.");
        }

        // Validación genérica: solo alfanuméricos, guiones y puntos (compatible con NIT, RUC, CUIT, RFC, etc.)
        if (!preg_match('/^[A-Za-z0-9\-\.]{3,30}$/', $trimmed)) {
            throw new InvalidArgumentException(
                "Formato de identificador fiscal inválido: '{$trimmed}'. Solo se permiten letras, números, guiones y puntos (3-30 caracteres)."
            );
        }

        $this->value = strtoupper($trimmed);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(TaxIdentifier $other): bool
    {
        return $this->value === $other->getValue();
    }
}
