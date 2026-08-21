<?php

namespace App\Modules\CashManagement\Application\UseCases;

use App\Modules\CashManagement\Domain\Repositories\CashSessionRepositoryInterface;
use App\Modules\CashManagement\Domain\Repositories\CashCountRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\Event;
use App\Modules\CashManagement\Domain\Events\CashSessionClosed;

class CloseCashSessionUseCase
{
    public function __construct(
        private CashSessionRepositoryInterface $sessionRepo,
        private CashCountRepositoryInterface $countRepo
    ) {}

    public function execute(string $sessionId, string $closedBy): void
    {
        $session = $this->sessionRepo->findById($sessionId);
        if (!$session) {
            throw new DomainException("Cash session not found.");
        }

        $latestCount = $this->countRepo->getLatestForSession($sessionId);
        if (!$latestCount) {
            throw new DomainException("Cannot close session without performing a cash count first.");
        }

        $session->close($closedBy, $latestCount);
        $this->sessionRepo->save($session);

        Event::dispatch(new CashSessionClosed($session->getId()));
    }
}
