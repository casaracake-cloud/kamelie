<?php

namespace App\Modules\CashManagement\Application\UseCases;

use App\Modules\CashManagement\Domain\Entities\CashCount;
use App\Modules\CashManagement\Domain\Repositories\CashSessionRepositoryInterface;
use App\Modules\CashManagement\Domain\Repositories\CashCountRepositoryInterface;
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Event;
use App\Modules\CashManagement\Domain\Events\CashCountPerformed;

class PerformCashCountUseCase
{
    public function __construct(
        private CashSessionRepositoryInterface $sessionRepo,
        private CashCountRepositoryInterface $countRepo
    ) {}

    public function execute(
        string $sessionId,
        float $countedAmount,
        ?string $observations,
        string $createdBy
    ): CashCount {
        $session = $this->sessionRepo->findById($sessionId);
        if (!$session) {
            throw new DomainException("Cash session not found.");
        }

        $expectedAmount = $session->getExpectedBalance();
        $difference = $countedAmount - $expectedAmount;

        $count = new CashCount(
            (string) Str::uuid(),
            $sessionId,
            $countedAmount,
            $expectedAmount,
            $difference,
            $observations,
            $createdBy
        );

        $this->countRepo->save($count);

        Event::dispatch(new CashCountPerformed($count->getId()));

        return $count;
    }
}
