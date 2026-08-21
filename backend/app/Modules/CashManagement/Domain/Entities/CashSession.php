<?php
namespace App\Modules\CashManagement\Domain\Entities;

use App\Modules\CashManagement\Domain\ValueObjects\CashSessionStatus;
use App\Modules\CashManagement\Domain\ValueObjects\PaymentMethod;
use App\Modules\CashManagement\Domain\ValueObjects\MovementType;
use DateTimeImmutable;
use DomainException;

class CashSession
{
    /** @var CashMovement[] */
    private array $movements = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $branchId,
        private ?string $pointOfSaleId,
        private string $cashRegisterId,
        private string $openedBy,
        private DateTimeImmutable $openedAt,
        private ?string $closedBy,
        private ?DateTimeImmutable $closedAt,
        private float $openingBalance,
        private float $closingBalance,
        private float $expectedBalance,
        private float $difference,
        private CashSessionStatus $status
    ) {}

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getBranchId(): string { return $this->branchId; }
    public function getPointOfSaleId(): ?string { return $this->pointOfSaleId; }
    public function getCashRegisterId(): string { return $this->cashRegisterId; }
    public function getOpenedBy(): string { return $this->openedBy; }
    public function getOpenedAt(): DateTimeImmutable { return $this->openedAt; }
    public function getClosedBy(): ?string { return $this->closedBy; }
    public function getClosedAt(): ?DateTimeImmutable { return $this->closedAt; }
    public function getOpeningBalance(): float { return $this->openingBalance; }
    public function getClosingBalance(): float { return $this->closingBalance; }
    public function getExpectedBalance(): float { return $this->expectedBalance; }
    public function getDifference(): float { return $this->difference; }
    public function getStatus(): CashSessionStatus { return $this->status; }
    public function getMovements(): array { return $this->movements; }

    public function loadMovements(array $movements): void
    {
        $this->movements = $movements;
    }

    public function addMovement(CashMovement $movement): void
    {
        if ($this->status->getValue() === CashSessionStatus::CLOSED) {
            throw new DomainException("Cannot add movement to a closed session.");
        }

        $this->movements[] = $movement;
        
        // Only CASH movements affect the physical cash register expected balance
        if ($movement->getPaymentMethod()->getValue() === PaymentMethod::CASH) {
            $this->expectedBalance += $movement->getAmount();
        }
    }

    public function close(string $closedBy, CashCount $count): void
    {
        if ($this->status->getValue() === CashSessionStatus::CLOSED) {
            throw new DomainException("Session is already closed.");
        }
        if ($count->getCashSessionId() !== $this->id) {
            throw new DomainException("Cash count does not belong to this session.");
        }

        $this->closedBy = $closedBy;
        $this->closedAt = new DateTimeImmutable();
        $this->closingBalance = $count->getCountedAmount();
        $this->difference = $count->getDifference();
        $this->status = new CashSessionStatus(CashSessionStatus::CLOSED);
    }
}
