<?php

namespace App\Modules\CashManagement\Application\UseCases;

use App\Modules\CashManagement\Domain\Entities\CashMovement;
use App\Modules\CashManagement\Domain\Repositories\CashSessionRepositoryInterface;
use App\Modules\CashManagement\Domain\ValueObjects\MovementType;
use App\Modules\CashManagement\Domain\ValueObjects\PaymentMethod;
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use App\Modules\CashManagement\Domain\Events\CashExpenseRegistered;

class RegisterCashExpenseUseCase
{
    public function __construct(private CashSessionRepositoryInterface $sessionRepo) {}

    public function execute(
        string $sessionId,
        float $amount,
        string $paymentMethodVal,
        ?string $referenceType,
        ?string $referenceId,
        ?string $referenceNumber,
        ?string $notes,
        string $createdBy
    ): string {
        $session = $this->sessionRepo->findById($sessionId);
        if (!$session) {
            throw new DomainException("Cash session not found.");
        }

        if ($amount <= 0) {
            throw new DomainException("Expense amount must be greater than zero.");
        }

        // Expenses subtract from the balance, so we store amount as negative
        $movement = new CashMovement(
            (string) Str::uuid(),
            $sessionId,
            new MovementType(MovementType::PURCHASE_EXPENSE),
            -$amount,
            new PaymentMethod($paymentMethodVal),
            $referenceType,
            $referenceId,
            $referenceNumber,
            $notes,
            $createdBy
        );

        $session->addMovement($movement);
        $this->sessionRepo->save($session);

        Event::dispatch(new CashExpenseRegistered($movement->getId()));

        return $movement->getId();
    }
}
