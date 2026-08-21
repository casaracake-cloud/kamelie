<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockTest extends TestCase
{
    use RefreshDatabase;

    private string $companyId;
    private string $productId;
    private string $variantId;
    private string $unitId;
    private string $branchId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyId = (string) Str::uuid();
        $this->seedInventoryData();
    }

    private function seedInventoryData(): void
    {
        DB::table('companies')->insert([
            'id' => $this->companyId, 'name' => 'Kamelie Test', 'tax_identifier' => 'TEST-001',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->branchId = (string) Str::uuid();
        DB::table('branches')->insert([
            'id' => $this->branchId, 'company_id' => $this->companyId, 'name' => 'Sucursal Principal',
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

        $categoryId = (string) Str::uuid();
        DB::table('categories')->insert([
            'id' => $categoryId, 'name' => 'Insumos',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $brandId = (string) Str::uuid();
        DB::table('brands')->insert([
            'id' => $brandId, 'name' => 'Kamelie',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->unitId = (string) Str::uuid();
        DB::table('units')->insert([
            'id' => $this->unitId, 'name' => 'Kilogramo', 'abbreviation' => 'kg',
            'company_id' => $this->companyId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->productId = (string) Str::uuid();
        DB::table('products')->insert([
            'id' => $this->productId, 'name' => 'Harina de Trigo',
            'type' => 'physical', 'company_id' => $this->companyId,
            'category_id' => $categoryId, 'brand_id' => $brandId,
            'base_unit_id' => $this->unitId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->variantId = (string) Str::uuid();
        DB::table('variants')->insert([
            'id' => $this->variantId, 'product_id' => $this->productId, 'sku' => 'SKU-001',
            'name' => 'Regular',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_view_stock_levels(): void
    {
        $response = $this->getJson('/api/v1/inventory/levels');
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_cannot_view_kardex(): void
    {
        $response = $this->getJson('/api/v1/inventory/kardex');
        $response->assertStatus(401);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_view_stock_levels(): void
    {
        $this->actingAsOperationalUser();

        $response = $this->getJson('/api/v1/inventory/levels');
        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_receive_stock(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAsOperationalUser();

        $response = $this->postJson('/api/v1/inventory/receive', [
            'warehouse_id'     => $this->branchId,
            'variant_id'       => $this->variantId,
            'quantity'         => 50,
            'unit_cost'        => 1.50,
            'type'             => 'PURCHASE_RECEIPT',
            'reference_type'   => 'PO',
            'reference_id'     => Str::uuid()->toString(),
            'reference_number' => 'PO-001',
            'unit_id'          => $this->unitId,
            'notes'            => 'Compra inicial de prueba',
        ]);

        // Accept 200 or 201 as success
        $this->assertContains($response->status(), [200, 201]);
    }
}


