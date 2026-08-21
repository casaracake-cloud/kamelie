<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $permission = DB::table('permissions')->where('key', 'pos.bake')->first();

        if ($permission === null) {
            $permissionId = Str::uuid()->toString();
            DB::table('permissions')->insert([
                'id' => $permissionId,
                'key' => 'pos.bake',
                'description' => 'Hornear productos congelados desde el punto de venta',
                'module' => 'pos',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $permissionId = $permission->id;
        }

        DB::table('roles')
            ->where('name', 'Cajera')
            ->whereNull('deleted_at')
            ->pluck('id')
            ->each(function (string $roleId) use ($permissionId): void {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            });
    }

    public function down(): void
    {
        $permission = DB::table('permissions')->where('key', 'pos.bake')->first();

        if ($permission !== null) {
            DB::table('role_permission')->where('permission_id', $permission->id)->delete();
            DB::table('permissions')->where('id', $permission->id)->delete();
        }
    }
};