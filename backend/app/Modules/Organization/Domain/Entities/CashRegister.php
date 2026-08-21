<?php

namespace App\Modules\Organization\Domain\Entities;

use App\Modules\Organization\Domain\ValueObjects\CashRegisterName;
use App\Modules\Organization\Domain\Events\CashRegisterCreated;

class CashRegister
{
    private string $id;
    private CashRegisterName $name;
    private string $pointOfSaleId;
    private array $domainEvents = [];

    public function __construct(string $id, CashRegisterName $name, string $pointOfSaleId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->pointOfSaleId = $pointOfSaleId;
    }

    public static function create(string $id, CashRegisterName $name, string $pointOfSaleId): self
    {
        $entity = new self($id, $name, $pointOfSaleId);
        $entity->recordDomainEvent(new CashRegisterCreated($id, $name->getValue(), $pointOfSaleId));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): CashRegisterName { return $this->name; }
    public function getPointOfSaleId(): string { return $this->pointOfSaleId; }

    public function updateName(CashRegisterName $newName): void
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
