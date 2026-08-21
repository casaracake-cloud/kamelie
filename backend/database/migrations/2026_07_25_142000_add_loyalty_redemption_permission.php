<?php

use App\Modules\Authorization\Infrastructure\DefaultRoleProvisioner;
use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Organization\Infrastructure\Models\CompanyModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        PermissionModel::firstOrCreate(
            ['key' => 'loyalty.redeem'],
            [
                'id' => Str::uuid()->toString(),
                'description' => 'Canjear puntos de clientes en venta',
                'module' => 'loyalty',
            ]
        );

        $provisioner = app(DefaultRoleProvisioner::class);
        CompanyModel::query()->pluck('id')->each(
            fn (string $companyId) => $provisioner->provision($companyId)
        );
    }

    public function down(): void
    {
        // Permission records are retained for audit consistency.
    }
};
