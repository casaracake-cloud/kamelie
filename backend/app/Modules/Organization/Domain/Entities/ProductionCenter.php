<?php

namespace App\Modules\Organization\Domain\Entities;

use App\Modules\Organization\Domain\ValueObjects\ProductionCenterName;
use App\Modules\Organization\Domain\Events\ProductionCenterCreated;

class ProductionCenter
{
    private string $id;
    private ProductionCenterName $name;
    private string $branchId;
    private array $domainEvents = [];

    public function __construct(string $id, ProductionCenterName $name, string $branchId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->branchId = $branchId;
    }

    public static function create(string $id, ProductionCenterName $name, string $branchId): self
    {
        $entity = new self($id, $name, $branchId);
        $entity->recordDomainEvent(new ProductionCenterCreated($id, $name->getValue(), $branchId));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): ProductionCenterName { return $this->name; }
    public function getBranchId(): string { return $this->branchId; }

    public function updateName(ProductionCenterName $newName): void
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
