<?php

namespace App\Modules\Suppliers\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Suppliers\Domain\Repositories\SupplierRepositoryInterface;
use App\Modules\Suppliers\Infrastructure\Repositories\EloquentSupplierRepository;

class SuppliersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SupplierRepositoryInterface::class, EloquentSupplierRepository::class);
    }
}
