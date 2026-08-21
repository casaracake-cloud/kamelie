<?php

namespace App\Modules\Identity\Domain\Events;

class IdentityRegistered
{
    public string $identityId;
    public string $email;
    public \DateTimeImmutable $occurredOn;

    public function __construct(string $identityId, string $email)
    {
        $this->identityId = $identityId;
        $this->email = $email;
        $this->occurredOn = new \DateTimeImmutable();
    }
}
