<?php

namespace App\Modules\Sales\Infrastructure;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Sales\Domain\Repositories\SalesShipmentRepositoryInterface;
use App\Modules\Sales\Infrastructure\Repositories\EloquentSalesOrderRepository;
use App\Modules\Sales\Infrastructure\Repositories\EloquentSalesShipmentRepository;
use App\Modules\Sales\Domain\Events\SalesShipmentConfirmed;
use App\Modules\Sales\Application\Listeners\UpdateSalesOrderOnShipmentHandler;

class SalesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SalesOrderRepositoryInterface::class, EloquentSalesOrderRepository::class);
        $this->app->bind(SalesShipmentRepositoryInterface::class, EloquentSalesShipmentRepository::class);
    }

    public function boot(): void
    {
        Event::listen(
            SalesShipmentConfirmed::class,
            [UpdateSalesOrderOnShipmentHandler::class, 'handle']
        );
    }
}
