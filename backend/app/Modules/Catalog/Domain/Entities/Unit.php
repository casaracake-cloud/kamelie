<?php

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Catalog\Domain\ValueObjects\UnitName;
use App\Modules\Catalog\Domain\Events\UnitCreated;

class Unit
{
    private string $id;
    private UnitName $name;
    private string $companyId;
    private string $abbreviation;
    private array $domainEvents = [];

    public function __construct(string $id, UnitName $name, string $companyId, string $abbreviation)
    {
        $this->id = $id;
        $this->name = $name;
        $this->companyId = $companyId;
        $this->abbreviation = $abbreviation;
    }

    public static function create(string $id, UnitName $name, string $companyId, string $abbreviation): self
    {
        $entity = new self($id, $name, $companyId, $abbreviation);
        $entity->recordDomainEvent(new UnitCreated($id, $name->getValue(), $companyId, $abbreviation));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): UnitName { return $this->name; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getAbbreviation(): string { return $this->abbreviation; }

    public function updateName(UnitName $newName): void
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
