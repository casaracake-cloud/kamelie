<?php
namespace App\Modules\CashManagement\Domain\Repositories;
use App\Modules\CashManagement\Domain\Entities\CashCount;
interface CashCountRepositoryInterface {
    public function save(CashCount $count): void;
    public function getLatestForSession(string $sessionId): ?CashCount;
}
