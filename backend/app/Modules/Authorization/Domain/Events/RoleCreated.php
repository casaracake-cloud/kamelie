<?php

namespace App\Modules\Authorization\Domain\Events;

class RoleCreated
{
    public string $roleId;
    public string $roleName;
    public ?string $companyId;
    public \DateTimeImmutable $occurredOn;

    public function __construct(string $roleId, string $roleName, ?string $companyId)
    {
        $this->roleId = $roleId;
        $this->roleName = $roleName;
        $this->companyId = $companyId;
        $this->occurredOn = new \DateTimeImmutable();
    }
}
