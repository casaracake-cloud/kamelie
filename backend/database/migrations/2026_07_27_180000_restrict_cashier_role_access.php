<?php

use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Authorization\Infrastructure\Models\RoleModel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Apply the operational access policy agreed for every existing Cajera role. */
    public function up(): void
    {
        PermissionModel::firstOrCreate(
            ['key' => 'pos.customer_search'],
            [
                'id' => (string) Str::uuid(),
                'description' => 'Buscar clientes desde el punto de venta',
                'module' => 'pos',
            ]
        );

        $permissionIds = PermissionModel::query()
            ->whereIn('key', [
                'pos.access',
                'pos.sell',
                'pos.customer_search',
                'cash.view',
                'cash.manage',
                'inventory.view',
                'inventory.receive',
                'attendance.self',
                'tasks.view',
                'tasks.complete',
                'loyalty.redeem',
                'ai.use',
            ])
            ->pluck('id')
            ->all();

        RoleModel::query()
            ->whereRaw('LOWER(name) = ?', ['cajera'])
            ->each(fn (RoleModel $role) => $role->permissions()->sync($permissionIds));
    }

    public function down(): void
    {
        // Los permisos son datos operativos; no se restauran automÃ¡ticamente al revertir.
    }
};
