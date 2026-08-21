<?php

namespace App\Modules\Authorization\Infrastructure;

use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Authorization\Infrastructure\Models\RoleModel;
use Illuminate\Support\Str;

class DefaultRoleProvisioner
{
    /** Create editable role presets for a newly created company. */
    public function provision(string $companyId): void
    {
        $all = PermissionModel::query()->pluck('id', 'key');
        $presets = [
            'Admin' => array_keys($all->all()),
            // La cajera trabaja desde POS, controla su asistencia y registra ingresos de stock.
            // No administra usuarios, clientes, recetas, finanzas ni la configuraciÃ³n del negocio.
            'Cajera' => ['pos.access', 'pos.sell', 'pos.customer_search', 'pos.bake', 'cash.view', 'cash.manage', 'inventory.view', 'inventory.receive', 'attendance.self', 'tasks.view', 'tasks.complete', 'loyalty.redeem', 'ai.use'],
            'Pastelera' => ['dashboard.view', 'catalog.view', 'inventory.view', 'inventory.receive', 'inventory.issue', 'production.view', 'production.recipes_manage', 'production.orders_manage', 'attendance.self', 'tasks.view', 'tasks.complete'],
            'Vendedora' => ['dashboard.view', 'pos.access', 'pos.sell', 'customers.view', 'customers.manage', 'loyalty.view', 'loyalty.redeem', 'attendance.self', 'tasks.view', 'tasks.complete'],
        ];

        foreach ($presets as $name => $keys) {
            $role = RoleModel::firstOrCreate(
                ['company_id' => $companyId, 'name' => $name],
                ['id' => Str::uuid()->toString(), 'description' => "Rol inicial: {$name}"]
            );

            // The roles can be edited by an administrator.  We only add missing
            // baseline permissions and never remove a custom permission here.
            // Admin is the exception: it must always retain every permission.
            $permissionIds = $all->only($keys)->values()->all();
            if ($name === 'Admin') {
                $role->permissions()->sync($permissionIds);
            } else {
                $role->permissions()->syncWithoutDetaching($permissionIds);
            }
        }
    }
}
