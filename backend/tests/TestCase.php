<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use App\Modules\Users\Infrastructure\Models\UserModel;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /** Authenticate the same Identity principal used by the application. */
    protected function actingAsOperationalUser(): static
    {
        $identity = IdentityModel::firstOrFail();
        $user = UserModel::where('identity_id', $identity->id)->firstOrFail();
        $keys = ['catalog.view', 'catalog.manage', 'inventory.view', 'inventory.receive', 'pos.access'];

        $permissionIds = collect($keys)->map(function (string $key): string {
            return PermissionModel::firstOrCreate(
                ['key' => $key],
                ['id' => (string) Str::uuid(), 'description' => $key, 'module' => explode('.', $key)[0]]
            )->id;
        })->all();

        $user->role->permissions()->syncWithoutDetaching($permissionIds);

        return $this->actingAs($identity);
    }
}
