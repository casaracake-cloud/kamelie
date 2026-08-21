<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

$company = DB::table('companies')->first();
if (!$company) {
    die("No company found");
}
$companyId = $company->id;

$brand = DB::table('brands')->first();
$brandId = $brand ? $brand->id : null;

$unit = DB::table('units')->where('abbreviation', 'un')->first();
$unitId = $unit ? $unit->id : DB::table('units')->first()->id;

$category = DB::table('categories')->where('name', 'General')->first();
$categoryId = $category ? $category->id : DB::table('categories')->first()->id;

DB::beginTransaction();
try {
    // 1. Create the Finished Good Product
    $prodId = (string) Str::uuid();
    DB::table('products')->insert([
        'id' => $prodId,
        'company_id' => $companyId,
        'category_id' => $categoryId,
        'base_unit_id' => $unitId,
        'brand_id' => $brandId,
        'name' => 'Galleta triple chocolate (masa)',
        'type' => 'physical',
        'product_type' => 'FinishedGood',
        'base_price' => 5.00, // Default selling price
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 2. Create Default Variant
    $varId = (string) Str::uuid();
    DB::table('variants')->insert([
        'id' => $varId,
        'product_id' => $prodId,
        'name' => 'Default',
        'sku' => 'FG-GALL-TRIP',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 3. Create the BOM
    $bomId = (string) Str::uuid();
    DB::table('bill_of_materials')->insert([
        'id' => $bomId,
        'company_id' => $companyId,
        'product_id' => $prodId,
        'reference' => 'Receta Original',
        'version' => 1,
        'base_quantity' => 48,
        'status' => 'Active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 4. Add Components
    $ingredients = [
        ['name' => 'Harina', 'qty' => 1.32],
        ['name' => 'Azúcar morena', 'qty' => 0.4],
        ['name' => 'Huevo', 'qty' => 4],
        ['name' => 'Vainilla', 'qty' => 0.02],
        ['name' => 'Mantequilla', 'qty' => 0.74],
        ['name' => 'Polvo de hornear', 'qty' => 0.016],
        ['name' => 'Bicarbonato', 'qty' => 0.012],
        ['name' => 'Maicena', 'qty' => 0.04],
        ['name' => 'Chocolate chip', 'qty' => 0.75],
        ['name' => 'Chocolate moneda', 'qty' => 0.125],
        ['name' => 'Chocolate picado', 'qty' => 0.125],
    ];

    foreach ($ingredients as $ing) {
        $insumo = DB::table('products')
            ->where('company_id', $companyId)
            ->where('name', 'ilike', '%' . $ing['name'] . '%') // Use ilike for case insensitivity if possible, or like
            ->first();
            
        if (!$insumo) {
            // fallback exact match
            $insumo = DB::table('products')
                ->where('company_id', $companyId)
                ->where('name', $ing['name'])
                ->first();
        }

        if (!$insumo) {
            throw new \Exception("Ingredient not found: " . $ing['name']);
        }

        DB::table('bom_components')->insert([
            'id' => (string) Str::uuid(),
            'bom_id' => $bomId,
            'product_id' => $insumo->id,
            'quantity' => $ing['qty'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    DB::commit();
    echo "Recipe 'Galleta triple chocolate (masa)' created successfully!\n";
} catch (\Exception $e) {
    DB::rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
