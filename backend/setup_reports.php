<?php

$basePath = __DIR__ . '/app/Modules/Reports';

$dirs = [
    "$basePath/Domain/Queries",
    "$basePath/Application/UseCases",
    "$basePath/Infrastructure/Models",
    "$basePath/Infrastructure/Queries",
    "$basePath/Presentation/Controllers"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ---------------------------------------------------------
// DOMAIN (Read Model Interfaces)
// ---------------------------------------------------------
$dashboardQueriesInterface = "<?php\nnamespace App\Modules\Reports\Domain\Queries;\n\ninterface DashboardQueriesInterface\n{\n    public function getTodaySales(string \$companyId): float;\n    public function getMonthlySales(string \$companyId): float;\n    public function getAverageTicket(string \$companyId): float;\n    public function getOpenCashSessionsCount(string \$companyId): int;\n    public function getCriticalStockProductsCount(string \$companyId): int;\n    public function getInventoryValuation(string \$companyId): float;\n    public function getPendingSalesOrdersCount(string \$companyId): int;\n    public function getPendingManufacturingOrdersCount(string \$companyId): int;\n}\n";
file_put_contents("$basePath/Domain/Queries/DashboardQueriesInterface.php", $dashboardQueriesInterface);

$salesQueriesInterface = "<?php\nnamespace App\Modules\Reports\Domain\Queries;\n\ninterface SalesReportsQueriesInterface\n{\n    public function getSalesByDateRange(string \$companyId, string \$startDate, string \$endDate): array;\n}\n";
file_put_contents("$basePath/Domain/Queries/SalesReportsQueriesInterface.php", $salesQueriesInterface);

// ---------------------------------------------------------
// APPLICATION (Use Cases)
// ---------------------------------------------------------
$kpiUseCase = "<?php\nnamespace App\Modules\Reports\Application\UseCases;\n\nuse App\Modules\Reports\Domain\Queries\DashboardQueriesInterface;\n\nclass GetDashboardKpisUseCase\n{\n    public function __construct(private DashboardQueriesInterface \$queries) {}\n\n    public function execute(string \$companyId): array\n    {\n        return [\n            'today_sales' => \$this->queries->getTodaySales(\$companyId),\n            'monthly_sales' => \$this->queries->getMonthlySales(\$companyId),\n            'average_ticket' => \$this->queries->getAverageTicket(\$companyId),\n            'open_cash_sessions' => \$this->queries->getOpenCashSessionsCount(\$companyId),\n            'critical_stock' => \$this->queries->getCriticalStockProductsCount(\$companyId),\n            'inventory_valuation' => \$this->queries->getInventoryValuation(\$companyId),\n            'pending_sales_orders' => \$this->queries->getPendingSalesOrdersCount(\$companyId),\n            'pending_production_orders' => \$this->queries->getPendingManufacturingOrdersCount(\$companyId),\n        ];\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/GetDashboardKpisUseCase.php", $kpiUseCase);

$salesReportUseCase = "<?php\nnamespace App\Modules\Reports\Application\UseCases;\n\nuse App\Modules\Reports\Domain\Queries\SalesReportsQueriesInterface;\n\nclass GetSalesReportUseCase\n{\n    public function __construct(private SalesReportsQueriesInterface \$queries) {}\n\n    public function execute(string \$companyId, string \$startDate, string \$endDate): array\n    {\n        return \$this->queries->getSalesByDateRange(\$companyId, \$startDate, \$endDate);\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/GetSalesReportUseCase.php", $salesReportUseCase);

// ---------------------------------------------------------
// INFRASTRUCTURE (Models)
// ---------------------------------------------------------
$reportModel = "<?php\nnamespace App\Modules\Reports\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass ReportDefinitionModel extends Model {\n    protected \$table = 'report_definitions';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'name', 'description', 'filters', 'columns', 'sort', 'created_by'];\n    protected \$casts = ['filters' => 'array', 'columns' => 'array', 'sort' => 'array'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/ReportDefinitionModel.php", $reportModel);

$dashboardModel = "<?php\nnamespace App\Modules\Reports\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass DashboardModel extends Model {\n    protected \$table = 'dashboards';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'user_id', 'name', 'is_default'];\n    public function widgets() { return \$this->hasMany(DashboardWidgetModel::class, 'dashboard_id', 'id')->orderBy('position'); }\n}\n";
file_put_contents("$basePath/Infrastructure/Models/DashboardModel.php", $dashboardModel);

$widgetModel = "<?php\nnamespace App\Modules\Reports\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass DashboardWidgetModel extends Model {\n    protected \$table = 'dashboard_widgets';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'dashboard_id', 'widget_type', 'position', 'size', 'configuration'];\n    protected \$casts = ['configuration' => 'array'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/DashboardWidgetModel.php", $widgetModel);

// ---------------------------------------------------------
// INFRASTRUCTURE (Queries via CQRS)
// ---------------------------------------------------------
$eloquentDashQueries = "<?php\nnamespace App\Modules\Reports\Infrastructure\Queries;\n\nuse App\Modules\Reports\Domain\Queries\DashboardQueriesInterface;\nuse Illuminate\Support\Facades\DB;\nuse Carbon\Carbon;\n\nclass EloquentDashboardQueries implements DashboardQueriesInterface\n{\n    public function getTodaySales(string \$companyId): float\n    {\n        return (float) DB::table('sales_orders')\n            ->where('company_id', \$companyId)\n            ->whereIn('status', ['Confirmed', 'Shipped', 'Completed'])\n            ->whereDate('created_at', Carbon::today())\n            ->sum('total_amount');\n    }\n\n    public function getMonthlySales(string \$companyId): float\n    {\n        return (float) DB::table('sales_orders')\n            ->where('company_id', \$companyId)\n            ->whereIn('status', ['Confirmed', 'Shipped', 'Completed'])\n            ->whereMonth('created_at', Carbon::now()->month)\n            ->whereYear('created_at', Carbon::now()->year)\n            ->sum('total_amount');\n    }\n\n    public function getAverageTicket(string \$companyId): float\n    {\n        // We can get this directly from the aggregated customer profiles or from raw sales\n        // From raw sales:\n        \$avg = DB::table('sales_orders')\n            ->where('company_id', \$companyId)\n            ->whereIn('status', ['Confirmed', 'Shipped', 'Completed'])\n            ->whereMonth('created_at', Carbon::now()->month)\n            ->avg('total_amount');\n        return (float) \$avg;\n    }\n\n    public function getOpenCashSessionsCount(string \$companyId): int\n    {\n        return DB::table('cash_sessions')\n            ->where('company_id', \$companyId)\n            ->where('status', 'Open')\n            ->count();\n    }\n\n    public function getCriticalStockProductsCount(string \$companyId): int\n    {\n        // Very simplified: assuming critical is quantity < 10 for now\n        return DB::table('inventory_levels')\n            ->join('products', 'inventory_levels.product_id', '=', 'products.id')\n            ->where('products.company_id', \$companyId)\n            ->whereRaw('(quantity_on_hand - quantity_reserved) <= 10')\n            ->count();\n    }\n\n    public function getInventoryValuation(string \$companyId): float\n    {\n        return (float) DB::table('inventory_levels')\n            ->join('products', 'inventory_levels.product_id', '=', 'products.id')\n            ->where('products.company_id', \$companyId)\n            ->sum(DB::raw('quantity_on_hand * average_cost'));\n    }\n\n    public function getPendingSalesOrdersCount(string \$companyId): int\n    {\n        return DB::table('sales_orders')\n            ->where('company_id', \$companyId)\n            ->whereIn('status', ['Draft', 'Confirmed'])\n            ->count();\n    }\n\n    public function getPendingManufacturingOrdersCount(string \$companyId): int\n    {\n        return DB::table('manufacturing_orders')\n            ->where('company_id', \$companyId)\n            ->whereIn('status', ['Draft', 'Confirmed', 'InProgress'])\n            ->count();\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/Queries/EloquentDashboardQueries.php", $eloquentDashQueries);

$eloquentSalesQueries = "<?php\nnamespace App\Modules\Reports\Infrastructure\Queries;\n\nuse App\Modules\Reports\Domain\Queries\SalesReportsQueriesInterface;\nuse Illuminate\Support\Facades\DB;\n\nclass EloquentSalesReportsQueries implements SalesReportsQueriesInterface\n{\n    public function getSalesByDateRange(string \$companyId, string \$startDate, string \$endDate): array\n    {\n        return DB::table('sales_orders')\n            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')\n            ->where('sales_orders.company_id', \$companyId)\n            ->whereBetween('sales_orders.created_at', [\$startDate . ' 00:00:00', \$endDate . ' 23:59:59'])\n            ->select(\n                'sales_orders.id',\n                'sales_orders.status',\n                'sales_orders.total_amount',\n                'sales_orders.created_at',\n                'customers.name as customer_name'\n            )\n            ->orderByDesc('sales_orders.created_at')\n            ->get()\n            ->toArray();\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/Queries/EloquentSalesReportsQueries.php", $eloquentSalesQueries);

$providerCode = "<?php\nnamespace App\Modules\Reports\Infrastructure;\n\nuse Illuminate\Support\ServiceProvider;\nuse App\Modules\Reports\Domain\Queries\DashboardQueriesInterface;\nuse App\Modules\Reports\Domain\Queries\SalesReportsQueriesInterface;\nuse App\Modules\Reports\Infrastructure\Queries\EloquentDashboardQueries;\nuse App\Modules\Reports\Infrastructure\Queries\EloquentSalesReportsQueries;\n\nclass ReportsServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n        \$this->app->bind(DashboardQueriesInterface::class, EloquentDashboardQueries::class);\n        \$this->app->bind(SalesReportsQueriesInterface::class, EloquentSalesReportsQueries::class);\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/ReportsServiceProvider.php", $providerCode);

// ---------------------------------------------------------
// PRESENTATION (Controllers)
// ---------------------------------------------------------
$dashController = "<?php\nnamespace App\Modules\Reports\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\Reports\Application\UseCases\GetDashboardKpisUseCase;\nuse Illuminate\Http\Request;\n\nclass DashboardController extends Controller\n{\n    public function __construct(private GetDashboardKpisUseCase \$getKpis) {}\n\n    public function getKpis(Request \$request)\n    {\n        // In a real app we get this from the Auth user's organization\n        \$companyId = '00000000-0000-0000-0000-000000000001';\n        \$kpis = \$this->getKpis->execute(\$companyId);\n        return response()->json(\$kpis);\n    }\n}\n";
file_put_contents("$basePath/Presentation/Controllers/DashboardController.php", $dashController);

$reportsController = "<?php\nnamespace App\Modules\Reports\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\Reports\Application\UseCases\GetSalesReportUseCase;\nuse Illuminate\Http\Request;\n\nclass ReportsController extends Controller\n{\n    public function __construct(private GetSalesReportUseCase \$getSales) {}\n\n    public function getSales(Request \$request)\n    {\n        \$companyId = '00000000-0000-0000-0000-000000000001';\n        \$start = \$request->query('start_date', date('Y-m-01'));\n        \$end = \$request->query('end_date', date('Y-m-d'));\n        \n        \$data = \$this->getSales->execute(\$companyId, \$start, \$end);\n        return response()->json(['data' => \$data]);\n    }\n}\n";
file_put_contents("$basePath/Presentation/Controllers/ReportsController.php", $reportsController);

echo "Scaffolding de Reports completo.\n";
