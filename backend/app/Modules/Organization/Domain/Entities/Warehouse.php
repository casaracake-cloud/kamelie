<?php

namespace App\Modules\Organization\Domain\Entities;

use App\Modules\Organization\Domain\ValueObjects\WarehouseName;
use App\Modules\Organization\Domain\Events\WarehouseCreated;

class Warehouse
{
    private string $id;
    private WarehouseName $name;
    private string $branchId;
    private array $domainEvents = [];

    public function __construct(string $id, WarehouseName $name, string $branchId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->branchId = $branchId;
    }

    public static function create(string $id, WarehouseName $name, string $branchId): self
    {
        $entity = new self($id, $name, $branchId);
        $entity->recordDomainEvent(new WarehouseCreated($id, $name->getValue(), $branchId));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): WarehouseName { return $this->name; }
    public function getBranchId(): string { return $this->branchId; }

    public function updateName(WarehouseName $newName): void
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
