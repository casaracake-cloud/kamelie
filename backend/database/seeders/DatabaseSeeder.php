<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with demo data.
     */
    public function run(): void
    {
        $this->command->info('Initializing Kamelie ERP Demo Data...');
        $this->call(PermissionSeeder::class);

        // Base IDs
        $companyId = '00000000-0000-0000-0000-000000000001';
        $userId = '00000000-0000-0000-0000-000000000002';
        $roleId = '00000000-0000-0000-0000-000000000003';
        $now = Carbon::now();

        // 1. Company
        DB::table('companies')->updateOrInsert(
            ['id' => $companyId],
            [
                'name' => 'Kamelie Demo S.A.',
                'tax_identifier' => '102938475',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        // 2. Roles & Users
        DB::table('roles')->updateOrInsert(
            ['id' => $roleId],
            [
                'company_id' => $companyId,
                'name' => 'Admin',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        app(\App\Modules\Authorization\Infrastructure\DefaultRoleProvisioner::class)->provision($companyId);

        $identityId = (string) Str::uuid();
        
        DB::table('identities')->updateOrInsert(
            ['email' => 'admin@kamelie.com'],
            [
                'id' => $identityId,
                'password_hash' => Hash::make('password'),
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('users')->updateOrInsert(
            ['identity_id' => $identityId, 'company_id' => $companyId],
            [
                'id' => $userId,
                'role_id' => $roleId,
                'first_name' => 'Admin',
                'last_name' => 'Kamelie',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        // 3. Payment Terms (Finance)
        $termCashId = (string) Str::uuid();
        $termCredit30Id = (string) Str::uuid();

        DB::table('payment_terms')->insert([
            [
                'id' => $termCashId,
                'company_id' => $companyId,
                'name' => 'Contado (Inmediato)',
                'is_credit' => false,
                'days_to_due' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $termCredit30Id,
                'company_id' => $companyId,
                'name' => 'Crédito 30 Días',
                'is_credit' => true,
                'days_to_due' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ]);

        // 4. Catalog (Categories, Units, Brands, Products, Variants)
        // 4. Catalog (Categories, Units, Brands, Products, Variants)
        $catInsumosId = (string) Str::uuid();
        $catProductosId = (string) Str::uuid();

        DB::table('categories')->insert([
            [
                'id' => $catInsumosId,
                'company_id' => $companyId,
                'name' => 'Insumos',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $catProductosId,
                'company_id' => $companyId,
                'name' => 'Productos Terminados',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ]);

        $unitKgId = (string) Str::uuid();
        $unitUnId = (string) Str::uuid();

        DB::table('units')->insert([
            [
                'id' => $unitKgId,
                'company_id' => $companyId,
                'name' => 'Kilogramos',
                'abbreviation' => 'Kg',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $unitUnId,
                'company_id' => $companyId,
                'name' => 'Unidad',
                'abbreviation' => 'Un',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ]);

        $brandId = (string) Str::uuid();
        DB::table('brands')->insert([
            'id' => $brandId,
            'company_id' => $companyId,
            'name' => 'Kamelie Bakery',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->command->info('Kamelie ERP Demo Data seeded successfully with Base configurations!');
    }
}
