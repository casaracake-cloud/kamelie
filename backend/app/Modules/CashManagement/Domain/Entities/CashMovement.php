<?php
namespace App\Modules\CashManagement\Domain\Entities;

use App\Modules\CashManagement\Domain\ValueObjects\MovementType;
use App\Modules\CashManagement\Domain\ValueObjects\PaymentMethod;
use DateTimeImmutable;

class CashMovement
{
    public function __construct(
        private string $id,
        private string $cashSessionId,
        private MovementType $movementType,
        private float $amount,
        private PaymentMethod $paymentMethod,
        private ?string $referenceType,
        private ?string $referenceId,
        private ?string $referenceNumber,
        private ?string $notes,
        private string $createdBy,
        private ?DateTimeImmutable $createdAt = null
    ) {
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
    }

    public function getId(): string { return $this->id; }
    public function getCashSessionId(): string { return $this->cashSessionId; }
    public function getMovementType(): MovementType { return $this->movementType; }
    public function getAmount(): float { return $this->amount; }
    public function getPaymentMethod(): PaymentMethod { return $this->paymentMethod; }
    public function getReferenceType(): ?string { return $this->referenceType; }
    public function getReferenceId(): ?string { return $this->referenceId; }
    public function getReferenceNumber(): ?string { return $this->referenceNumber; }
    public function getNotes(): ?string { return $this->notes; }
    public function getCreatedBy(): string { return $this->createdBy; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
