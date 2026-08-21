<?php

namespace App\Modules\Organization\Infrastructure;

use App\Modules\Organization\Domain\Repositories\CompanyRepositoryInterface;
use App\Modules\Organization\Infrastructure\Repositories\EloquentCompanyRepository;
use App\Modules\Organization\Domain\Repositories\BranchRepositoryInterface;
use App\Modules\Organization\Infrastructure\Repositories\EloquentBranchRepository;
use App\Modules\Organization\Domain\Repositories\WarehouseRepositoryInterface;
use App\Modules\Organization\Infrastructure\Repositories\EloquentWarehouseRepository;
use App\Modules\Organization\Domain\Repositories\ProductionCenterRepositoryInterface;
use App\Modules\Organization\Infrastructure\Repositories\EloquentProductionCenterRepository;
use App\Modules\Organization\Domain\Repositories\PointOfSaleRepositoryInterface;
use App\Modules\Organization\Infrastructure\Repositories\EloquentPointOfSaleRepository;
use App\Modules\Organization\Domain\Repositories\CashRegisterRepositoryInterface;
use App\Modules\Organization\Infrastructure\Repositories\EloquentCashRegisterRepository;
use Illuminate\Support\ServiceProvider;

class OrganizationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CompanyRepositoryInterface::class, EloquentCompanyRepository::class);
        $this->app->bind(BranchRepositoryInterface::class, EloquentBranchRepository::class);
        $this->app->bind(WarehouseRepositoryInterface::class, EloquentWarehouseRepository::class);
        $this->app->bind(ProductionCenterRepositoryInterface::class, EloquentProductionCenterRepository::class);
        $this->app->bind(PointOfSaleRepositoryInterface::class, EloquentPointOfSaleRepository::class);
        $this->app->bind(CashRegisterRepositoryInterface::class, EloquentCashRegisterRepository::class);
    }
}
