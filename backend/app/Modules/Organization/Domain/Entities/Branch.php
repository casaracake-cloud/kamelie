<?php

namespace App\Modules\Organization\Domain\Entities;

use App\Modules\Organization\Domain\ValueObjects\BranchName;
use App\Modules\Organization\Domain\Events\BranchCreated;

class Branch
{
    private string $id;
    private BranchName $name;
    private string $companyId;
    private array $domainEvents = [];

    public function __construct(string $id, BranchName $name, string $companyId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->companyId = $companyId;
    }

    public static function create(string $id, BranchName $name, string $companyId): self
    {
        $entity = new self($id, $name, $companyId);
        $entity->recordDomainEvent(new BranchCreated($id, $name->getValue(), $companyId));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): BranchName { return $this->name; }
    public function getCompanyId(): string { return $this->companyId; }

    public function updateName(BranchName $newName): void
    {
        $this->name = $newName;
    }

    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    private function recordDomainEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }
}
