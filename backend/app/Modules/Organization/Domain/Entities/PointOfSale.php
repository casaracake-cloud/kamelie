<?php

namespace App\Modules\Organization\Domain\Entities;

use App\Modules\Organization\Domain\ValueObjects\PointOfSaleName;
use App\Modules\Organization\Domain\Events\PointOfSaleCreated;

class PointOfSale
{
    private string $id;
    private PointOfSaleName $name;
    private string $branchId;
    private array $domainEvents = [];

    public function __construct(string $id, PointOfSaleName $name, string $branchId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->branchId = $branchId;
    }

    public static function create(string $id, PointOfSaleName $name, string $branchId): self
    {
        $entity = new self($id, $name, $branchId);
        $entity->recordDomainEvent(new PointOfSaleCreated($id, $name->getValue(), $branchId));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): PointOfSaleName { return $this->name; }
    public function getBranchId(): string { return $this->branchId; }

    public function updateName(PointOfSaleName $newName): void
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
