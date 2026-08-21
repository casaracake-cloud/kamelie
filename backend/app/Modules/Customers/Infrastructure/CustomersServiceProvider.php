<?php

namespace App\Modules\Customers\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Modules\Customers\Infrastructure\Repositories\EloquentCustomerRepository;

class CustomersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerRepositoryInterface::class, EloquentCustomerRepository::class);
    }
}
