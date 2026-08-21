<?php

namespace App\Modules\Identity\Domain\ValueObjects;

class PasswordHash
{
    private string $hash;

    public function __construct(string $hash)
    {
        $this->hash = $hash;
    }

    public static function createFromPlain(string $plainPassword): self
    {
        // En Laravel usamos el facade Hash, o simplemente password_hash en PHP nativo.
        // Dado que estamos en el Domain, no deberíamos depender fuertemente de Facades, 
        // pero por practicidad en Laravel usamos la función helper de bcrypt.
        return new self(password_hash($plainPassword, PASSWORD_BCRYPT));
    }

    public function verify(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->hash);
    }

    public function getValue(): string
    {
        return $this->hash;
    }
}
