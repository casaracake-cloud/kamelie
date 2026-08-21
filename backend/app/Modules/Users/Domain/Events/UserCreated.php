<?php

namespace App\Modules\Users\Domain\Events;

class UserCreated
{
    public string $userId;
    public string $companyId;
    public string $identityId;
    public \DateTimeImmutable $occurredOn;

    public function __construct(string $userId, string $companyId, string $identityId)
    {
        $this->userId = $userId;
        $this->companyId = $companyId;
        $this->identityId = $identityId;
        $this->occurredOn = new \DateTimeImmutable();
    }
}
