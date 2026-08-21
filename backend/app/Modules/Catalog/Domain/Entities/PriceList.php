<?php

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Catalog\Domain\ValueObjects\PriceListName;
use App\Modules\Catalog\Domain\Events\PriceListCreated;

class PriceList
{
    private string $id;
    private PriceListName $name;
    private string $companyId;
    private array $domainEvents = [];

    public function __construct(string $id, PriceListName $name, string $companyId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->companyId = $companyId;
    }

    public static function create(string $id, PriceListName $name, string $companyId): self
    {
        $entity = new self($id, $name, $companyId);
        $entity->recordDomainEvent(new PriceListCreated($id, $name->getValue(), $companyId));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): PriceListName { return $this->name; }
    public function getCompanyId(): string { return $this->companyId; }

    public function updateName(PriceListName $newName): void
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
