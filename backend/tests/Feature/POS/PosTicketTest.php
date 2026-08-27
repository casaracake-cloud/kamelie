<?php

namespace Tests\Feature\POS;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Modules\Authorization\Infrastructure\Models\PermissionModel;
use App\Modules\Users\Infrastructure\Models\UserModel;

class PosTicketTest extends TestCase
{
    use RefreshDatabase;

    private string $companyId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyId = (string) Str::uuid();
        $this->seedBaseData();
    }

    private function seedBaseData(): void
    {
        DB::table('companies')->insert([
            'id' => $this->companyId, 'name' => 'Kamelie Test', 'tax_identifier' => 'TEST-001',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = (string) Str::uuid();
        DB::table('roles')->insert([
            'id' => $roleId, 'company_id' => $this->companyId,
            'name' => 'Cajera', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('identities')->insert([
            'id' => (string) Str::uuid(), 'email' => 'cajera@kamelie.io',
            'password_hash' => bcrypt('secret'), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $identityId = DB::table('identities')->where('email', 'cajera@kamelie.io')->value('id');

        DB::table('users')->insert([
            'id' => (string) Str::uuid(), 'identity_id' => $identityId,
            'company_id' => $this->companyId, 'role_id' => $roleId,
            'first_name' => 'Maria', 'last_name' => 'Cajera',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_access_pos_products(): void
    {
        $response = $this->getJson('/api/pos/products');
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_create_a_ticket(): void
    {
        $response = $this->postJson('/api/pos/tickets', [
            'items' => [['product_id' => Str::uuid(), 'quantity' => 1]],
        ]);
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_void_a_ticket(): void
    {
        $fakeTicketId = (string) Str::uuid();
        $response = $this->postJson("/api/pos/tickets/{$fakeTicketId}/void");
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_list_tickets(): void
    {
        $response = $this->getJson('/api/pos/tickets');
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_list_pos_products(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->getJson('/api/pos/products');
        // Should return 200 (even if empty list) — not 401
        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cash_sale_stores_received_amount_and_calculates_change(): void
    {
        $sessionId = $this->authenticateSellerAndCreateCashSession();

        $response = $this->postJson('/api/pos/tickets', [
            'session_id' => $sessionId,
            'lines' => [[
                'product_id' => null,
                'quantity' => 1,
                'is_extra' => true,
                'name' => 'Producto manual',
                'unit_price' => 10,
            ]],
            'payment_method' => 'Cash',
            'cash_received' => 50,
            'sales_channel' => 'Store',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('cash_received', '50.00')
            ->assertJsonPath('change_due', '40.00');

        $this->assertDatabaseHas('pos_tickets', [
            'cash_session_id' => $sessionId,
            'total_amount' => 10,
            'cash_received' => 50,
            'change_due' => 40,
        ]);
        $this->assertDatabaseHas('cash_movements', [
            'cash_session_id' => $sessionId,
            'amount' => 10,
            'payment_method' => 'Cash',
        ]);
        $this->assertDatabaseHas('cash_sessions', [
            'id' => $sessionId,
            'closing_balance' => 10,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cash_sale_rejects_an_amount_lower_than_the_total(): void
    {
        $sessionId = $this->authenticateSellerAndCreateCashSession();

        $response = $this->postJson('/api/pos/tickets', [
            'session_id' => $sessionId,
            'lines' => [[
                'product_id' => null,
                'quantity' => 1,
                'is_extra' => true,
                'name' => 'Producto manual',
                'unit_price' => 10,
            ]],
            'payment_method' => 'Cash',
            'cash_received' => 5,
            'sales_channel' => 'Store',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cash_received']);

        $this->assertDatabaseMissing('pos_tickets', [
            'cash_session_id' => $sessionId,
        ]);
    }

    private function authenticateSellerAndCreateCashSession(): string
    {
        $this->actingAsOperationalUser();

        $user = UserModel::query()->firstOrFail();
        $permission = PermissionModel::firstOrCreate(
            ['key' => 'pos.sell'],
            ['id' => (string) Str::uuid(), 'description' => 'Cobrar ventas en POS', 'module' => 'pos']
        );
        $user->role->permissions()->syncWithoutDetaching([$permission->id]);

        $branchId = (string) Str::uuid();
        DB::table('branches')->insert([
            'id' => $branchId,
            'name' => 'Sucursal Central',
            'company_id' => $this->companyId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sessionId = (string) Str::uuid();
        DB::table('cash_sessions')->insert([
            'id' => $sessionId,
            'company_id' => $this->companyId,
            'branch_id' => $branchId,
            'cash_register_id' => (string) Str::uuid(),
            'opened_by' => $user->id,
            'opened_at' => now(),
            'opening_balance' => 0,
            'closing_balance' => 0,
            'expected_balance' => 0,
            'difference' => 0,
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $sessionId;
    }
}


