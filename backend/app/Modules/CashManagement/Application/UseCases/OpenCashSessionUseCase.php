<?php

namespace App\Modules\CashManagement\Application\UseCases;

use App\Modules\CashManagement\Domain\Entities\CashSession;
use App\Modules\CashManagement\Domain\Repositories\CashSessionRepositoryInterface;
use App\Modules\CashManagement\Domain\ValueObjects\CashSessionStatus;
use DomainException;
use Illuminate\Support\Str;
use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use App\Modules\CashManagement\Domain\Events\CashSessionOpened;

class OpenCashSessionUseCase
{
    public function __construct(private CashSessionRepositoryInterface $sessionRepo) {}

    public function execute(
        string $companyId,
        string $branchId,
        ?string $pointOfSaleId,
        string $cashRegisterId,
        string $openedBy,
        float $openingBalance
    ): CashSession {
        // Validation: Ensure there's no active session for this register
        $activeSession = $this->sessionRepo->findActiveSessionForRegister($cashRegisterId);
        if ($activeSession) {
            throw new DomainException("Cash register {$cashRegisterId} already has an open session.");
        }

        $session = new CashSession(
            (string) Str::uuid(),
            $companyId,
            $branchId,
            $pointOfSaleId,
            $cashRegisterId,
            $openedBy,
            new DateTimeImmutable(),
            null, // closedBy
            null, // closedAt
            $openingBalance, // openingBalance
            $openingBalance, // closingBalance starts with the physical opening fund
            $openingBalance, // expectedBalance
            0, // difference
            new CashSessionStatus(CashSessionStatus::OPEN)
        );

        $this->sessionRepo->save($session);

        Event::dispatch(new CashSessionOpened($session->getId()));

        return $session;
    }
}
