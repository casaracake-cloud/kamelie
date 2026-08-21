<?php
namespace App\Modules\Reports\Domain\Queries;

interface DashboardQueriesInterface
{
    public function getTodaySales(string $companyId): float;
    public function getMonthlySales(string $companyId): float;
    public function getAverageTicket(string $companyId): float;
    public function getOpenCashSessionsCount(string $companyId): int;
    public function getCriticalStockProductsCount(string $companyId): int;
    public function getInventoryValuation(string $companyId): float;
    public function getPendingSalesOrdersCount(string $companyId): int;
    public function getPendingManufacturingOrdersCount(string $companyId): int;
    
    // POS Analytics
    public function getSalesByChannel(string $companyId): array;
    public function getSalesByAdvertisingSource(string $companyId): array;
    public function getSalesByPaymentMethod(string $companyId): array;
    public function getSalesLast7Days(string $companyId): array;
    public function getTopProducts(string $companyId, int $limit = 4): array;
}
