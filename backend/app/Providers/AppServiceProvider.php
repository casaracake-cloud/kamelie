<?php

namespace App\Providers;

use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Inertia::share('auth', function (Request $request): ?array {
            $identity = $request->user();

            if (! $identity instanceof IdentityModel) {
                return null;
            }

            $user = $identity->user()->with('role.permissions')->first();

            if ($user === null || $user->role === null) {
                return null;
            }

            return [
                'user' => [
                    'id' => (string) $user->id,
                    'name' => trim($user->first_name.' '.$user->last_name),
                    'role' => $user->role->name,
                ],
                'permissions' => $user->role->permissions
                    ->pluck('key')
                    ->values()
                    ->all(),
            ];
        });

        \Illuminate\Support\Facades\RateLimiter::for('store-feedback', fn (\Illuminate\Http\Request $request) => \Illuminate\Cache\RateLimiting\Limit::perMinute(3)->by($request->ip()));
        \Illuminate\Support\Facades\Event::subscribe(\App\Modules\Loyalty\Infrastructure\Listeners\LoyaltyEventSubscriber::class);
        \Illuminate\Support\Facades\Event::listen(
            \App\Modules\Organization\Domain\Events\CompanyCreated::class,
            fn (\App\Modules\Organization\Domain\Events\CompanyCreated $event) => app(\App\Modules\Authorization\Infrastructure\DefaultRoleProvisioner::class)->provision($event->companyId)
        );
    }
}
