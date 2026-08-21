<?php

namespace Tests\Feature\POS;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
}


