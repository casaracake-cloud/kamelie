<?php

namespace Database\Seeders;

use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // ── Companies ──────────────────────────────
            ['key' => 'companies.view',   'description' => 'Ver listado de empresas',           'module' => 'companies'],
            ['key' => 'companies.create', 'description' => 'Crear nuevas empresas',             'module' => 'companies'],
            ['key' => 'companies.update', 'description' => 'Editar datos de empresas',          'module' => 'companies'],
            ['key' => 'companies.delete', 'description' => 'Eliminar empresas',                 'module' => 'companies'],

            // ── Users ──────────────────────────────────
            ['key' => 'users.view',       'description' => 'Ver listado de usuarios',           'module' => 'users'],
            ['key' => 'users.create',     'description' => 'Crear nuevos usuarios',             'module' => 'users'],
            ['key' => 'users.update',     'description' => 'Editar datos de usuarios',          'module' => 'users'],
            ['key' => 'users.delete',     'description' => 'Desactivar usuarios',               'module' => 'users'],

            // ── Roles ──────────────────────────────────
            ['key' => 'roles.view',       'description' => 'Ver listado de roles',              'module' => 'roles'],
            ['key' => 'roles.create',     'description' => 'Crear nuevos roles',                'module' => 'roles'],
            ['key' => 'roles.update',     'description' => 'Editar roles y permisos',           'module' => 'roles'],
            ['key' => 'roles.delete',     'description' => 'Eliminar roles',                    'module' => 'roles'],

            // ── Audit ──────────────────────────────────
            ['key' => 'audit.view',       'description' => 'Ver registro de auditoría',         'module' => 'audit'],
            ['key' => 'dashboard.view', 'description' => 'Ver tablero operativo', 'module' => 'dashboard'],
            ['key' => 'catalog.view', 'description' => 'Ver catÃ¡logo', 'module' => 'catalog'],
            ['key' => 'catalog.manage', 'description' => 'Gestionar productos e insumos', 'module' => 'catalog'],
            ['key' => 'customers.view', 'description' => 'Ver clientes', 'module' => 'customers'],
            ['key' => 'customers.manage', 'description' => 'Gestionar clientes', 'module' => 'customers'],
            ['key' => 'suppliers.view', 'description' => 'Ver proveedores', 'module' => 'suppliers'],
            ['key' => 'suppliers.manage', 'description' => 'Gestionar proveedores', 'module' => 'suppliers'],
            ['key' => 'inventory.view', 'description' => 'Ver existencias y kardex', 'module' => 'inventory'],
            ['key' => 'inventory.receive', 'description' => 'Registrar recepciones de inventario', 'module' => 'inventory'],
            ['key' => 'inventory.issue', 'description' => 'Registrar salidas de inventario', 'module' => 'inventory'],
            ['key' => 'inventory.transfer', 'description' => 'Transferir inventario', 'module' => 'inventory'],
            ['key' => 'production.view', 'description' => 'Ver recetas y Ã³rdenes de producciÃ³n', 'module' => 'production'],
            ['key' => 'production.recipes_manage', 'description' => 'Crear y gestionar recetas', 'module' => 'production'],
            ['key' => 'production.orders_manage', 'description' => 'Crear y operar Ã³rdenes de producciÃ³n', 'module' => 'production'],
            ['key' => 'pos.access', 'description' => 'Acceder al punto de venta', 'module' => 'pos'],
            ['key' => 'pos.sell', 'description' => 'Registrar ventas en punto de venta', 'module' => 'pos'],
            ['key' => 'pos.bake', 'description' => 'Hornear productos congelados desde el punto de venta', 'module' => 'pos'],
            ['key' => 'pos.customer_search', 'description' => 'Buscar clientes desde el punto de venta', 'module' => 'pos'],
            ['key' => 'pos.void', 'description' => 'Anular ventas en punto de venta', 'module' => 'pos'],
            ['key' => 'cash.view', 'description' => 'Ver sesiones de caja', 'module' => 'cash'],
            ['key' => 'cash.manage', 'description' => 'Abrir, cerrar y ajustar caja', 'module' => 'cash'],
            ['key' => 'sales.view', 'description' => 'Ver pedidos y despachos', 'module' => 'sales'],
            ['key' => 'sales.manage', 'description' => 'Gestionar pedidos y despachos', 'module' => 'sales'],
            ['key' => 'loyalty.view', 'description' => 'Ver cuentas de fidelizaciÃ³n', 'module' => 'loyalty'],
            ['key' => 'loyalty.manage', 'description' => 'Gestionar reglas y ajustes de fidelizaciÃ³n', 'module' => 'loyalty'],
            ['key' => 'loyalty.redeem', 'description' => 'Canjear puntos de clientes en venta', 'module' => 'loyalty'],
            ['key' => 'attendance.self', 'description' => 'Registrar y consultar asistencia propia', 'module' => 'attendance'],
            ['key' => 'attendance.view', 'description' => 'Ver asistencia del personal', 'module' => 'attendance'],
            ['key' => 'tasks.view', 'description' => 'Ver lista de tareas', 'module' => 'tasks'],
            ['key' => 'tasks.complete', 'description' => 'Completar tareas asignadas', 'module' => 'tasks'],
            ['key' => 'tasks.manage', 'description' => 'Crear y gestionar tareas', 'module' => 'tasks'],
            ['key' => 'organization.manage', 'description' => 'Gestionar sucursales, almacenes y puntos de venta', 'module' => 'organization'],
            ['key' => 'purchasing.view', 'description' => 'Ver compras y recepciones', 'module' => 'purchasing'],
            ['key' => 'purchasing.manage', 'description' => 'Gestionar compras y recepciones', 'module' => 'purchasing'],
            ['key' => 'finance.view', 'description' => 'Ver cuentas financieras', 'module' => 'finance'],
            ['key' => 'finance.manage', 'description' => 'Registrar pagos y gestiones financieras', 'module' => 'finance'],
            ['key' => 'reports.view', 'description' => 'Ver reportes', 'module' => 'reports'],
            ['key' => 'workflows.view', 'description' => 'Ver automatizaciones', 'module' => 'workflows'],
            ['key' => 'workflows.manage', 'description' => 'Gestionar automatizaciones', 'module' => 'workflows'],
            ['key' => 'ai.use', 'description' => 'Usar asistente de IA', 'module' => 'ai'],
            ['key' => 'crm.view', 'description' => 'Ver perfiles de clientes', 'module' => 'crm'],
            ['key' => 'crm.manage', 'description' => 'Gestionar perfiles de clientes', 'module' => 'crm'],
        ];

        foreach ($permissions as $perm) {
            PermissionModel::firstOrCreate(
                ['key' => $perm['key']],
                array_merge($perm, ['id' => Str::uuid()->toString()])
            );
        }
    }
}
