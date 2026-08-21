<?php
namespace App\Modules\Purchasing\Domain\Repositories;
use App\Modules\Purchasing\Domain\Entities\PurchaseOrder;
interface PurchaseOrderRepositoryInterface {
    public function save(PurchaseOrder $po): void;
    public function findById(string $id): ?PurchaseOrder;
    public function nextNumber(string $companyId): string;
}
