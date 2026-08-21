<?php
namespace App\Modules\Reports\Infrastructure\Queries;

use App\Modules\Reports\Domain\Queries\DashboardQueriesInterface;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EloquentDashboardQueries implements DashboardQueriesInterface
{
    public function getTodaySales(string $companyId): float
    {
        return (float) DB::table('pos_tickets')
            ->whereDate('created_at', Carbon::today())
            ->sum('total_amount');
    }

    public function getMonthlySales(string $companyId): float
    {
        return (float) DB::table('pos_tickets')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('total_amount');
    }

    public function getAverageTicket(string $companyId): float
    {
        $avg = DB::table('pos_tickets')
            ->whereMonth('created_at', Carbon::now()->month)
            ->avg('total_amount');
        return (float) $avg;
    }

    public function getOpenCashSessionsCount(string $companyId): int
    {
        return DB::table('cash_sessions')
            ->where('status', 'Open')
            ->count();
    }

    public function getCriticalStockProductsCount(string $companyId): int
    {
        // Pending inventory_levels table creation
        return 0;
    }

    public function getInventoryValuation(string $companyId): float
    {
        // Pending inventory_levels table creation
        return 0.0;
    }

    public function getPendingSalesOrdersCount(string $companyId): int
    {
        return DB::table('sales_orders')
            ->where('company_id', $companyId)
            ->whereIn('status', ['Draft', 'Confirmed'])
            ->count();
    }

    public function getPendingManufacturingOrdersCount(string $companyId): int
    {
        return DB::table('manufacturing_orders')
            ->where('company_id', $companyId)
            ->whereIn('status', ['Draft', 'Confirmed', 'InProgress'])
            ->count();
    }

    public function getSalesByChannel(string $companyId): array
    {
        return DB::table('pos_tickets')
            ->where('company_id', $companyId)
            ->select('sales_channel as name', DB::raw('SUM(total_amount) as value'))
            ->groupBy('sales_channel')
            ->get()
            ->toArray();
    }

    public function getSalesByAdvertisingSource(string $companyId): array
    {
        return DB::table('pos_tickets')
            ->where('company_id', $companyId)
            ->select('advertising_source as name', DB::raw('SUM(total_amount) as value'))
            ->groupBy('advertising_source')
            ->get()
            ->toArray();
    }

    public function getSalesByPaymentMethod(string $companyId): array
    {
        return DB::table('pos_tickets')
            ->where('company_id', $companyId)
            ->select('payment_method as name', DB::raw('SUM(total_amount) as value'))
            ->groupBy('payment_method')
            ->get()
            ->toArray();
    }

    public function getSalesLast7Days(string $companyId): array
    {
        // For SQLite compatibility using DATE function. Real apps might use raw queries for MySQL/Postgres.
        $sales = DB::table('pos_tickets')
            ->where('company_id', $companyId)
            ->where('created_at', '>=', now()->subDays(7))
            ->where('status', 'Completed')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(total_amount) as total'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date', 'asc')
            ->get();

        // Format dates to short days like "Lun", "Mar"
        $formatted = [];
        $days = ['Sun' => 'Dom', 'Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mié', 'Thu' => 'Jue', 'Fri' => 'Vie', 'Sat' => 'Sáb'];
        
        foreach ($sales as $sale) {
            $dayName = date('D', strtotime($sale->date));
            $formatted[] = [
                'name' => $days[$dayName] ?? $dayName,
                'ventas' => (float) $sale->total
            ];
        }

        return $formatted;
    }

    public function getTopProducts(string $companyId, int $limit = 4): array
    {
        $products = DB::table('pos_ticket_lines')
            ->join('pos_tickets', 'pos_ticket_lines.pos_ticket_id', '=', 'pos_tickets.id')
            ->where('pos_tickets.company_id', $companyId)
            ->where('pos_tickets.status', 'Completed')
            ->select('pos_ticket_lines.product_name as name', DB::raw('SUM(pos_ticket_lines.quantity) as cantidad'))
            ->groupBy('pos_ticket_lines.product_name')
            ->orderByDesc('cantidad')
            ->limit($limit)
            ->get();
            
        return $products->toArray();
    }
}
