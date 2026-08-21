<?php

namespace App\Modules\CashManagement\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\CashManagement\Domain\Repositories\CashSessionRepositoryInterface;
use App\Modules\CashManagement\Domain\Repositories\CashCountRepositoryInterface;
use App\Modules\CashManagement\Infrastructure\Repositories\EloquentCashSessionRepository;
use App\Modules\CashManagement\Infrastructure\Repositories\EloquentCashCountRepository;

class CashManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CashSessionRepositoryInterface::class, EloquentCashSessionRepository::class);
        $this->app->bind(CashCountRepositoryInterface::class, EloquentCashCountRepository::class);
    }

    public function boot(): void
    {
        // Event listeners can be registered here if needed
    }
}
