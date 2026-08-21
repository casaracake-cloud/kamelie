<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * The first inventory migration mistakenly referenced branches instead of
     * warehouses.  Existing rows are preserved: legacy branch ids are mapped
     * to a warehouse in that branch before the foreign keys are corrected.
     */
    public function up(): void
    {
        $tables = ['stock_levels', 'stock_movements', 'stock_reservations'];

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $legacyBranchIds = DB::table($table)
                ->leftJoin('warehouses', 'warehouses.id', '=', "$table.warehouse_id")
                ->whereNull('warehouses.id')
                ->pluck("$table.warehouse_id")
                ->unique();

            foreach ($legacyBranchIds as $branchId) {
                $branchExists = DB::table('branches')->where('id', $branchId)->exists();

                if (!$branchExists) {
                    continue;
                }

                $warehouse = DB::table('warehouses')
                    ->where('branch_id', $branchId)
                    ->orderBy('created_at')
                    ->first();

                if (!$warehouse) {
                    $warehouseId = (string) Str::uuid();
                    $now = now();
                    DB::table('warehouses')->insert([
                        'id' => $warehouseId,
                        'name' => 'Almacén principal',
                        'branch_id' => $branchId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $warehouseId = $warehouse->id;
                }

                DB::table($table)
                    ->where('warehouse_id', $branchId)
                    ->update(['warehouse_id' => $warehouseId]);
            }

            Schema::table($table, function ($table) {
                $table->dropForeign(['warehouse_id']);
                $table->foreign('warehouse_id')
                    ->references('id')
                    ->on('warehouses')
                    ->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        // This data repair is intentionally irreversible.
    }
};
