<?php
namespace App\Modules\CashManagement\Domain\Repositories;
use App\Modules\CashManagement\Domain\Entities\CashSession;
interface CashSessionRepositoryInterface {
    public function save(CashSession $session): void;
    public function findById(string $id): ?CashSession;
    public function findActiveSessionForRegister(string $cashRegisterId): ?CashSession;
}
