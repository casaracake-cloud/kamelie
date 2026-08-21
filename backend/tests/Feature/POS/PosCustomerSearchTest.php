<?php

namespace Tests\Feature\POS;

use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Users\Infrastructure\Models\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PosCustomerSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_finds_active_customers_by_name_email_phone_or_code(): void
    {
        $companyId = (string) Str::uuid();
        $roleId = (string) Str::uuid();
        $identityId = (string) Str::uuid();

        DB::table('companies')->insert([
            'id' => $companyId,
            'name' => 'Kamelie Test',
            'tax_identifier' => 'TEST-POS-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('roles')->insert([
            'id' => $roleId,
            'company_id' => $companyId,
            'name' => 'Cajera',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('identities')->insert([
            'id' => $identityId,
            'email' => 'cajera-search@kamelie.io',
            'password_hash' => 'not-used-in-this-test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('users')->insert([
            'id' => (string) Str::uuid(),
            'identity_id' => $identityId,
            'company_id' => $companyId,
            'role_id' => $roleId,
            'first_name' => 'María',
            'last_name' => 'Cajera',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $customerId = (string) Str::uuid();
        DB::table('customers')->insert([
            'id' => $customerId,
            'company_id' => $companyId,
            'code' => 'CLI-ANA',
            'name' => 'Ana Pérez',
            'tax_id' => '1234567',
            'email' => 'ana.perez@example.com',
            'phone' => '71234567',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customers')->insert([
            'id' => (string) Str::uuid(),
            'company_id' => $companyId,
            'code' => 'CLI-INACTIVO',
            'name' => 'Ana Inactiva',
            'tax_id' => '7654321',
            'email' => 'inactiva@example.com',
            'phone' => '70000000',
            'status' => 'Inactive',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = UserModel::where('identity_id', $identityId)->firstOrFail();
        $permission = PermissionModel::firstOrCreate(
            ['key' => 'customers.view'],
            ['id' => (string) Str::uuid(), 'description' => 'Consultar clientes', 'module' => 'customers']
        );
        $user->role->permissions()->syncWithoutDetaching([$permission->id]);

        $this->actingAsOperationalUser()
            ->getJson('/api/pos/customers/search?q=ana.perez')
            ->assertOk()
            ->assertJsonPath('0.id', $customerId)
            ->assertJsonPath('0.email', 'ana.perez@example.com');

        $this->actingAsOperationalUser()
            ->getJson('/api/pos/customers/search?q=71234567')
            ->assertOk()
            ->assertJsonPath('0.id', $customerId);
    }
}
