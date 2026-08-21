<?php
namespace App\Modules\Reports\Application\UseCases;

use App\Modules\Reports\Domain\Queries\DashboardQueriesInterface;

class GetDashboardKpisUseCase
{
    public function __construct(private DashboardQueriesInterface $queries) {}

    public function execute(string $companyId): array
    {
        return [
            'today_sales' => $this->queries->getTodaySales($companyId),
            'monthly_sales' => $this->queries->getMonthlySales($companyId),
            'average_ticket' => $this->queries->getAverageTicket($companyId),
            'open_cash_sessions' => $this->queries->getOpenCashSessionsCount($companyId),
            'critical_stock' => $this->queries->getCriticalStockProductsCount($companyId),
            'inventory_valuation' => $this->queries->getInventoryValuation($companyId),
            'pending_sales_orders' => $this->queries->getPendingSalesOrdersCount($companyId),
            'pending_production_orders' => $this->queries->getPendingManufacturingOrdersCount($companyId),
            
            // POS Analytics
            'sales_by_channel' => $this->queries->getSalesByChannel($companyId),
            'sales_by_advertising' => $this->queries->getSalesByAdvertisingSource($companyId),
            'sales_by_payment_method' => $this->queries->getSalesByPaymentMethod($companyId),
            'sales_trend' => $this->queries->getSalesLast7Days($companyId),
            'top_products' => $this->queries->getTopProducts($companyId, 5),
        ];
    }
}
