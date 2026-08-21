<?php

namespace Tests\Feature\Catalog;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    private string $companyId;
    private array $authUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyId = (string) Str::uuid();
        $this->authUser  = $this->createAndAuthenticateUser();
    }

    private function createAndAuthenticateUser(): array
    {
        DB::table('companies')->insert([
            'id' => $this->companyId, 'name' => 'Kamelie Test', 'tax_identifier' => 'TEST-001',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = (string) Str::uuid();
        DB::table('roles')->insert([
            'id' => $roleId, 'company_id' => $this->companyId,
            'name' => 'Admin', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $identityId = (string) Str::uuid();
        DB::table('identities')->insert([
            'id' => $identityId, 'email' => 'admin@kamelie.io',
            'password_hash' => bcrypt('secret'), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $userId = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $userId, 'identity_id' => $identityId, 'company_id' => $this->companyId,
            'role_id' => $roleId, 'first_name' => 'Admin', 'last_name' => 'User',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['user_id' => $userId, 'identity_id' => $identityId];
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_list_brands(): void
    {
        $response = $this->getJson('/api/v1/brands');
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_list_brands(): void
    {
        // Create a brand directly in DB
        DB::table('brands')->insert([
            'id' => (string) Str::uuid(), 'name' => 'Kamelie Bakery',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAsOperationalUser();

        $response = $this->getJson('/api/v1/brands');
        $response->assertStatus(200);
        $response->assertJsonFragment(['name' => 'Kamelie Bakery']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_create_a_brand(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->postJson('/api/v1/brands', [
            'name'       => 'Coca-Cola',
            'company_id' => $this->companyId,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('brands', ['name' => 'Coca-Cola']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function brand_name_is_required(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->postJson('/api/v1/brands', [
            'company_id' => $this->companyId,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_update_a_brand(): void
    {
        $brandId = (string) Str::uuid();
        DB::table('brands')->insert([
            'id' => $brandId, 'name' => 'Old Name',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAsOperationalUser();

        $response = $this->putJson("/api/v1/brands/{$brandId}", ['name' => 'New Name']);

        $response->assertStatus(200);
        $this->assertDatabaseHas('brands', ['id' => $brandId, 'name' => 'New Name']);
    }
}


