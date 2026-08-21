<?php
namespace App\Modules\Sales\Domain\Repositories;
use App\Modules\Sales\Domain\Entities\SalesOrder;
interface SalesOrderRepositoryInterface {
    public function save(SalesOrder $so): void;
    public function findById(string $id): ?SalesOrder;
    public function nextNumber(string $companyId): string;
}
