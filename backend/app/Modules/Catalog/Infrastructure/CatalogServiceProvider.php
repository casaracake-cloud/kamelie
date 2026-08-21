<?php

namespace App\Modules\Catalog\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Catalog\Domain\Repositories\CategoryRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Repositories\EloquentCategoryRepository;
use App\Modules\Catalog\Domain\Repositories\BrandRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Repositories\EloquentBrandRepository;
use App\Modules\Catalog\Domain\Repositories\UnitRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Repositories\EloquentUnitRepository;
use App\Modules\Catalog\Domain\Repositories\ProductRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Repositories\EloquentProductRepository;
use App\Modules\Catalog\Domain\Repositories\VariantRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Repositories\EloquentVariantRepository;
use App\Modules\Catalog\Domain\Repositories\PriceListRepositoryInterface;
use App\Modules\Catalog\Infrastructure\Repositories\EloquentPriceListRepository;

class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);
        $this->app->bind(BrandRepositoryInterface::class, EloquentBrandRepository::class);
        $this->app->bind(UnitRepositoryInterface::class, EloquentUnitRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);
        $this->app->bind(VariantRepositoryInterface::class, EloquentVariantRepository::class);
        $this->app->bind(PriceListRepositoryInterface::class, EloquentPriceListRepository::class);
    }
}
