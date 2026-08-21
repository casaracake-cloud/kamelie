<?php

namespace App\Modules\Production\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Production\Domain\Repositories\BillOfMaterialsRepositoryInterface;
use App\Modules\Production\Domain\Repositories\ManufacturingOrderRepositoryInterface;
use App\Modules\Production\Infrastructure\Repositories\EloquentBillOfMaterialsRepository;
use App\Modules\Production\Infrastructure\Repositories\EloquentManufacturingOrderRepository;

class ProductionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BillOfMaterialsRepositoryInterface::class, EloquentBillOfMaterialsRepository::class);
        $this->app->bind(ManufacturingOrderRepositoryInterface::class, EloquentManufacturingOrderRepository::class);
    }

    public function boot(): void
    {
        // Event listeners can be registered here if needed
    }
}
