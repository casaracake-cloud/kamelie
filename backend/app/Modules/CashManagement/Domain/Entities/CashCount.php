<?php
namespace App\Modules\CashManagement\Domain\Entities;

use DateTimeImmutable;

class CashCount
{
    public function __construct(
        private string $id,
        private string $cashSessionId,
        private float $countedAmount,
        private float $expectedAmount,
        private float $difference,
        private ?string $observations,
        private string $createdBy,
        private ?DateTimeImmutable $createdAt = null
    ) {
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
    }

    public function getId(): string { return $this->id; }
    public function getCashSessionId(): string { return $this->cashSessionId; }
    public function getCountedAmount(): float { return $this->countedAmount; }
    public function getExpectedAmount(): float { return $this->expectedAmount; }
    public function getDifference(): float { return $this->difference; }
    public function getObservations(): ?string { return $this->observations; }
    public function getCreatedBy(): string { return $this->createdBy; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
