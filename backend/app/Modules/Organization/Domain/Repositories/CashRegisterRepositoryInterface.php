<?php

namespace App\Modules\Organization\Domain\Repositories;

use App\Modules\Organization\Domain\Entities\CashRegister;

interface CashRegisterRepositoryInterface
{
    public function save(CashRegister $entity): void;
    public function findById(string $id): ?CashRegister;
    public function findByPointOfSaleId(string $pointOfSaleId): array;
}
