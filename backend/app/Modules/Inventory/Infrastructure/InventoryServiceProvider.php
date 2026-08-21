<?php

namespace App\Modules\Inventory\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Inventory\Domain\Repositories\StockMovementRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockLevelRepositoryInterface;
use App\Modules\Inventory\Domain\Repositories\StockReservationRepositoryInterface;
use App\Modules\Inventory\Infrastructure\Repositories\EloquentStockMovementRepository;
use App\Modules\Inventory\Infrastructure\Repositories\EloquentStockLevelRepository;
use App\Modules\Inventory\Infrastructure\Repositories\EloquentStockReservationRepository;

class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StockMovementRepositoryInterface::class, EloquentStockMovementRepository::class);
        $this->app->bind(StockLevelRepositoryInterface::class, EloquentStockLevelRepository::class);
        $this->app->bind(StockReservationRepositoryInterface::class, EloquentStockReservationRepository::class);
    }

    public function boot(): void
    {
        // Boot events or listeners
    }
}
