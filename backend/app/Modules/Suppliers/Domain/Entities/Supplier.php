<?php

namespace App\Modules\Suppliers\Domain\Entities;

use App\Modules\Suppliers\Domain\ValueObjects\SupplierName;
use App\Modules\Suppliers\Domain\ValueObjects\SupplierStatus;
use App\Modules\Suppliers\Domain\Events\SupplierCreated;

class Supplier
{
    private array $domainEvents = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $code,
        private SupplierName $name,
        private string $taxId,
        private SupplierStatus $status,
        private ?string $createdBy = null,
        private ?string $updatedBy = null,
        private ?string $deletedBy = null
    ) {}

    public static function create(string $id, string $companyId, string $code, string $name, string $taxId, ?string $createdBy = null): self
    {
        $entity = new self($id, $companyId, $code, new SupplierName($name), $taxId, new SupplierStatus(SupplierStatus::ACTIVE), $createdBy, $createdBy);
        $entity->recordDomainEvent(new SupplierCreated($id));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getCode(): string { return $this->code; }
    public function getName(): SupplierName { return $this->name; }
    public function getTaxId(): string { return $this->taxId; }
    public function getStatus(): SupplierStatus { return $this->status; }
    public function getCreatedBy(): ?string { return $this->createdBy; }
    public function getUpdatedBy(): ?string { return $this->updatedBy; }
    public function getDeletedBy(): ?string { return $this->deletedBy; }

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
