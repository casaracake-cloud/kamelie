<?php

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Domain\Repositories\IdentityRepositoryInterface;
use App\Modules\Identity\Infrastructure\Repositories\EloquentIdentityRepository;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            IdentityRepositoryInterface::class,
            EloquentIdentityRepository::class
        );
    }
}
