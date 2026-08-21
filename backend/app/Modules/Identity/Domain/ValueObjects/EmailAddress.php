<?php

namespace App\Modules\Identity\Domain\ValueObjects;

use InvalidArgumentException;

class EmailAddress
{
    private string $email;

    public function __construct(string $email)
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Formato de correo electrónico inválido: {$email}");
        }

        $this->email = strtolower(trim($email));
    }

    public function getValue(): string
    {
        return $this->email;
    }

    public function equals(EmailAddress $other): bool
    {
        return $this->email === $other->getValue();
    }
}
