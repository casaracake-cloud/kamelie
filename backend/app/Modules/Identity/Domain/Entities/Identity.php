<?php

namespace App\Modules\Identity\Domain\Entities;

use App\Modules\Identity\Domain\ValueObjects\EmailAddress;
use App\Modules\Identity\Domain\ValueObjects\PasswordHash;

class Identity
{
    private string $id;
    private EmailAddress $email;
    private PasswordHash $password;
    private ?\DateTimeImmutable $emailVerifiedAt;

    public function __construct(
        string $id,
        EmailAddress $email,
        PasswordHash $password,
        ?\DateTimeImmutable $emailVerifiedAt = null
    ) {
        $this->id = $id;
        $this->email = $email;
        $this->password = $password;
        $this->emailVerifiedAt = $emailVerifiedAt;
    }

    public static function create(string $id, EmailAddress $email, PasswordHash $password): self
    {
        return new self($id, $email, $password);
    }

    public function verifyPassword(string $plainPassword): bool
    {
        return $this->password->verify($plainPassword);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getEmail(): EmailAddress
    {
        return $this->email;
    }

    public function getPassword(): PasswordHash
    {
        return $this->password;
    }

    public function getEmailVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }
}
