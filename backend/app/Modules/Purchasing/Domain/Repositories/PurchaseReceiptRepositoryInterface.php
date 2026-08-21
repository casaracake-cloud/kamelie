<?php
namespace App\Modules\Purchasing\Domain\Repositories;
use App\Modules\Purchasing\Domain\Entities\PurchaseReceipt;
interface PurchaseReceiptRepositoryInterface {
    public function save(PurchaseReceipt $pr): void;
    public function findById(string $id): ?PurchaseReceipt;
    public function nextNumber(string $companyId): string;
}
