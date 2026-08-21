<?php

namespace App\Modules\Customers\Domain\Entities;

use App\Modules\Customers\Domain\ValueObjects\CustomerName;
use App\Modules\Customers\Domain\ValueObjects\CustomerStatus;
use App\Modules\Customers\Domain\Events\CustomerCreated;

class Customer
{
    private array $domainEvents = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $code,
        private CustomerName $name,
        private string $taxId,
        private CustomerStatus $status,
        private ?string $email = null,
        private ?string $phone = null,
        private ?string $address = null,
        private string $type = 'Individual',
        private ?string $createdBy = null,
        private ?string $updatedBy = null,
        private ?string $deletedBy = null
    ) {}

    public static function create(
        string $id,
        string $companyId,
        string $code,
        string $name,
        string $taxId,
        string $createdBy,
        ?string $email = null,
        ?string $phone = null,
        ?string $address = null,
        string $type = 'Individual'
    ): self {
        $entity = new self(
            $id, $companyId, $code,
            new CustomerName($name), $taxId,
            new CustomerStatus(CustomerStatus::ACTIVE),
            $email, $phone, $address, $type,
            $createdBy, $createdBy
        );
        $entity->recordDomainEvent(new CustomerCreated($id));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getCode(): string { return $this->code; }
    public function getName(): CustomerName { return $this->name; }
    public function getTaxId(): string { return $this->taxId; }
    public function getStatus(): CustomerStatus { return $this->status; }
    public function getEmail(): ?string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getAddress(): ?string { return $this->address; }
    public function getType(): string { return $this->type; }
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
