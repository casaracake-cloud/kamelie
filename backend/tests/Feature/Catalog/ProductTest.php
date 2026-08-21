<?php

namespace Tests\Feature\Catalog;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private string $companyId;
    private string $categoryId;
    private string $brandId;
    private string $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyId = (string) Str::uuid();
        $this->seedCatalogData();
    }

    private function seedCatalogData(): void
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

        DB::table('identities')->insert([
            'id' => (string) Str::uuid(), 'email' => 'admin@kamelie.io',
            'password_hash' => bcrypt('secret'), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $identityId = DB::table('identities')->where('email', 'admin@kamelie.io')->value('id');

        DB::table('users')->insert([
            'id' => (string) Str::uuid(), 'identity_id' => $identityId,
            'company_id' => $this->companyId, 'role_id' => $roleId,
            'first_name' => 'Admin', 'last_name' => 'User',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Seed a category, brand and unit for product creation
        $this->categoryId = (string) Str::uuid();
        DB::table('categories')->insert([
            'id' => $this->categoryId, 'name' => 'Insumos',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->brandId = (string) Str::uuid();
        DB::table('brands')->insert([
            'id' => $this->brandId, 'name' => 'Kamelie Bakery',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->unitId = (string) Str::uuid();
        DB::table('units')->insert([
            'id' => $this->unitId, 'name' => 'Kilogramo', 'abbreviation' => 'kg',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_list_products(): void
    {
        $response = $this->getJson('/api/v1/products');
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_list_products(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->getJson('/api/v1/products');
        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_create_a_product(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->postJson('/api/v1/products', [
            'name'         => 'Harina de Trigo',
            'type'         => 'physical',
            'company_id'   => $this->companyId,
            'category_id'  => $this->categoryId,
            'brand_id'     => $this->brandId,
            'base_unit_id' => $this->unitId,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('products', ['name' => 'Harina de Trigo']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function product_name_is_required(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->postJson('/api/v1/products', [
            'type'        => 'physical',
            'company_id'  => $this->companyId,
            'category_id' => $this->categoryId,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }
}


