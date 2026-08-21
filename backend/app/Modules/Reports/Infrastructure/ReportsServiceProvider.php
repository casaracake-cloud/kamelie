<?php
namespace App\Modules\Reports\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Reports\Domain\Queries\DashboardQueriesInterface;
use App\Modules\Reports\Domain\Queries\SalesReportsQueriesInterface;
use App\Modules\Reports\Infrastructure\Queries\EloquentDashboardQueries;
use App\Modules\Reports\Infrastructure\Queries\EloquentSalesReportsQueries;

class ReportsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DashboardQueriesInterface::class, EloquentDashboardQueries::class);
        $this->app->bind(SalesReportsQueriesInterface::class, EloquentSalesReportsQueries::class);
    }
}
