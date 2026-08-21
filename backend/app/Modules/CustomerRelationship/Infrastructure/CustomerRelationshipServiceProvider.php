<?php
namespace App\Modules\CustomerRelationship\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\CustomerRelationship\Domain\Repositories\CustomerProfileRepositoryInterface;
use App\Modules\CustomerRelationship\Infrastructure\Repositories\EloquentCustomerProfileRepository;

class CustomerRelationshipServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerProfileRepositoryInterface::class, EloquentCustomerProfileRepository::class);
    }
}
