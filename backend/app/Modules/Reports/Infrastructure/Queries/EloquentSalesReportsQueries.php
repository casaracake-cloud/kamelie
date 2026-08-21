<?php
namespace App\Modules\Reports\Infrastructure\Queries;

use App\Modules\Reports\Domain\Queries\SalesReportsQueriesInterface;
use Illuminate\Support\Facades\DB;

class EloquentSalesReportsQueries implements SalesReportsQueriesInterface
{
    public function getSalesByDateRange(string $companyId, string $startDate, string $endDate): array
    {
        return DB::table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.company_id', $companyId)
            ->whereBetween('sales_orders.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select(
                'sales_orders.id',
                'sales_orders.status',
                'sales_orders.total_amount',
                'sales_orders.created_at',
                'customers.name as customer_name'
            )
            ->orderByDesc('sales_orders.created_at')
            ->get()
            ->toArray();
    }
}
