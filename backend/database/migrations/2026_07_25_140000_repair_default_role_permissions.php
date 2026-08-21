<?php

use App\Modules\Authorization\Infrastructure\DefaultRoleProvisioner;
use App\Modules\Organization\Infrastructure\Models\CompanyModel;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Restore default permissions for companies created before role presets existed. */
    public function up(): void
    {
        $provisioner = app(DefaultRoleProvisioner::class);

        CompanyModel::query()->pluck('id')->each(
            fn (string $companyId) => $provisioner->provision($companyId)
        );
    }

    public function down(): void
    {
        // Permission repairs are intentionally not reverted.
    }
};
