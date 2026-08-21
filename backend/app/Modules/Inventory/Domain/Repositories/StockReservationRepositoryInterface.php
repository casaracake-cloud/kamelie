<?php

namespace App\Modules\Inventory\Domain\Repositories;

use App\Modules\Inventory\Domain\Entities\StockReservation;

interface StockReservationRepositoryInterface
{
    public function save(StockReservation $entity): void;
    public function findById(string $id): ?StockReservation;
}
