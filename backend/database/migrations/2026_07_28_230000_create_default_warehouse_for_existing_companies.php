<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Ensure every existing company can receive stock on its first day of use. */
    public function up(): void
    {
        $now = now();

        foreach (DB::table('companies')->select('id')->get() as $company) {
            $branch = DB::table('branches')
                ->where('company_id', $company->id)
                ->whereNull('deleted_at')
                ->orderBy('created_at')
                ->first();

            if (!$branch) {
                $branchId = (string) Str::uuid();
                DB::table('branches')->insert([
                    'id' => $branchId,
                    'company_id' => $company->id,
                    'name' => 'Sucursal principal',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $branchId = $branch->id;
            }

            $hasWarehouse = DB::table('warehouses')
                ->where('branch_id', $branchId)
                ->whereNull('deleted_at')
                ->exists();

            if (!$hasWarehouse) {
                DB::table('warehouses')->insert([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'name' => 'Almacén principal',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Existing organization data must never be deleted on rollback.
    }
};
