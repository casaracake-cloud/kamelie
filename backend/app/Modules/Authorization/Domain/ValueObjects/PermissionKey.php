<?php

namespace App\Modules\Authorization\Domain\ValueObjects;

use InvalidArgumentException;

class PermissionKey
{
    private string $key;

    public function __construct(string $key)
    {
        $trimmed = trim($key);

        // Formato: modulo.accion (e.g., "companies.create", "users.delete")
        if (!preg_match('/^[a-z_]+\.[a-z_]+$/', $trimmed)) {
            throw new InvalidArgumentException(
                "Formato de permiso inválido: '{$trimmed}'. Debe ser 'modulo.accion' (e.g., 'companies.create')."
            );
        }

        $this->key = $trimmed;
    }

    public function getValue(): string
    {
        return $this->key;
    }

    public function getModule(): string
    {
        return explode('.', $this->key)[0];
    }

    public function getAction(): string
    {
        return explode('.', $this->key)[1];
    }

    public function equals(PermissionKey $other): bool
    {
        return $this->key === $other->getValue();
    }
}
