<?php

namespace App\Modules\Organization\Domain\Entities;

use App\Modules\Organization\Domain\Enums\CompanyStatus;
use App\Modules\Organization\Domain\ValueObjects\CompanyName;
use App\Modules\Organization\Domain\ValueObjects\TaxIdentifier;

class Company
{
    private string $id;
    private CompanyName $name;
    private TaxIdentifier $taxIdentifier;
    private CompanyStatus $status;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $suspendedAt;

    public function __construct(
        string $id,
        CompanyName $name,
        TaxIdentifier $taxIdentifier,
        CompanyStatus $status,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $suspendedAt = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->taxIdentifier = $taxIdentifier;
        $this->status = $status;
        $this->createdAt = $createdAt;
        $this->suspendedAt = $suspendedAt;
    }

    public static function create(string $id, CompanyName $name, TaxIdentifier $taxIdentifier): self
    {
        return new self(
            $id,
            $name,
            $taxIdentifier,
            CompanyStatus::Active,
            new \DateTimeImmutable()
        );
    }

    public function suspend(): void
    {
        if ($this->status === CompanyStatus::Suspended) {
            throw new \DomainException("La empresa ya se encuentra suspendida.");
        }

        $this->status = CompanyStatus::Suspended;
        $this->suspendedAt = new \DateTimeImmutable();
    }

    public function reactivate(): void
    {
        if ($this->status === CompanyStatus::Active) {
            throw new \DomainException("La empresa ya se encuentra activa.");
        }

        $this->status = CompanyStatus::Active;
        $this->suspendedAt = null;
    }

    public function rename(CompanyName $newName): void
    {
        $this->name = $newName;
    }

    // ── Accessors ──────────────────────────────────────────

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): CompanyName
    {
        return $this->name;
    }

    public function getTaxIdentifier(): TaxIdentifier
    {
        return $this->taxIdentifier;
    }

    public function getStatus(): CompanyStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getSuspendedAt(): ?\DateTimeImmutable
    {
        return $this->suspendedAt;
    }

    public function isActive(): bool
    {
        return $this->status === CompanyStatus::Active;
    }
}
