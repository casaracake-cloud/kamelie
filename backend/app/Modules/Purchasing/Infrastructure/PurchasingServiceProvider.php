<?php

namespace App\Modules\Purchasing\Infrastructure;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Modules\Purchasing\Domain\Repositories\PurchaseOrderRepositoryInterface;
use App\Modules\Purchasing\Domain\Repositories\PurchaseReceiptRepositoryInterface;
use App\Modules\Purchasing\Infrastructure\Repositories\EloquentPurchaseOrderRepository;
use App\Modules\Purchasing\Infrastructure\Repositories\EloquentPurchaseReceiptRepository;
use App\Modules\Purchasing\Domain\Events\PurchaseReceiptConfirmed;
use App\Modules\Purchasing\Application\Listeners\UpdatePurchaseOrderOnReceiptHandler;

class PurchasingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PurchaseOrderRepositoryInterface::class, EloquentPurchaseOrderRepository::class);
        $this->app->bind(PurchaseReceiptRepositoryInterface::class, EloquentPurchaseReceiptRepository::class);
    }

    public function boot(): void
    {
        Event::listen(
            PurchaseReceiptConfirmed::class,
            [UpdatePurchaseOrderOnReceiptHandler::class, 'handle']
        );
    }
}
