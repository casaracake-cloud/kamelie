<?php

namespace App\Modules\Organization\Domain\Events;

class CompanyCreated
{
    public string $companyId;
    public string $companyName;
    public string $taxIdentifier;
    public \DateTimeImmutable $occurredOn;

    public function __construct(string $companyId, string $companyName, string $taxIdentifier)
    {
        $this->companyId = $companyId;
        $this->companyName = $companyName;
        $this->taxIdentifier = $taxIdentifier;
        $this->occurredOn = new \DateTimeImmutable();
    }
}
