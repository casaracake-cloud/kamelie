<?php
namespace App\Modules\Sales\Domain\Repositories;
use App\Modules\Sales\Domain\Entities\SalesShipment;
interface SalesShipmentRepositoryInterface {
    public function save(SalesShipment $sh): void;
    public function findById(string $id): ?SalesShipment;
    public function nextNumber(string $companyId): string;
}
