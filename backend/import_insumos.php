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

$branch = DB::table('branches')->first();
$branchId = $branch ? $branch->id : null;

$brand = DB::table('brands')->first();
$brandId = $brand ? $brand->id : null;
if (!$brandId) {
    $brandId = (string) Str::uuid();
    DB::table('brands')->insert([
        'id' => $brandId,
        'company_id' => $companyId,
        'name' => 'Generica',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

// Helper to get or create category
function getCategory($name, $companyId) {
    $cat = DB::table('categories')->where('name', 'like', $name)->first();
    if (!$cat) {
        $id = (string) Str::uuid();
        DB::table('categories')->insert([
            'id' => $id,
            'company_id' => $companyId,
            'name' => ucfirst(strtolower($name)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return $id;
    }
    return $cat->id;
}

// Helper to get unit
function getUnit($unitName) {
    $map = [
        'Kilogramos (kg)' => 'kg',
        'Litros (L)' => 'l',
        'Unidades (uds)' => 'un',
        'Gramos (g)' => 'g'
    ];
    $abbr = $map[$unitName] ?? 'un';
    $unit = DB::table('units')->where('abbreviation', $abbr)->first();
    return $unit ? $unit->id : null; // In Base seeder, units are created
}

$items = [
    ['name' => 'Harina', 'cat' => 'Secos', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 7.00],
    ['name' => 'Azúcar morena', 'cat' => 'Secos', 'qty' => 38.60, 'unit' => 'Kilogramos (kg)', 'cost' => 7.22],
    ['name' => 'Huevo', 'cat' => 'Proteina', 'qty' => 8.00, 'unit' => 'Unidades (uds)', 'cost' => 0.72],
    ['name' => 'Vainilla', 'cat' => 'Liquido', 'qty' => 5.80, 'unit' => 'Litros (L)', 'cost' => 20.00],
    ['name' => 'Mantequilla', 'cat' => 'Lacteos', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 35.00],
    ['name' => 'Polvo de hornear', 'cat' => 'Secos', 'qty' => 5.93, 'unit' => 'Kilogramos (kg)', 'cost' => 40.00],
    ['name' => 'Bicarbonato', 'cat' => 'Secos', 'qty' => 5.93, 'unit' => 'Kilogramos (kg)', 'cost' => 40.00],
    ['name' => 'Maicena', 'cat' => 'Secos', 'qty' => 4.96, 'unit' => 'Kilogramos (kg)', 'cost' => 10.00],
    ['name' => 'Chocolate chip', 'cat' => 'Chocolate', 'qty' => 9.25, 'unit' => 'Kilogramos (kg)', 'cost' => 60.00],
    ['name' => 'Chocolate moneda', 'cat' => 'Chocolate', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 64.67],
    ['name' => 'Chocolate picado', 'cat' => 'Chocolate', 'qty' => 9.88, 'unit' => 'Kilogramos (kg)', 'cost' => 80.00],
    ['name' => 'Chocolate blanco monedas', 'cat' => 'Chocolate', 'qty' => 29.82, 'unit' => 'Gramos (g)', 'cost' => 50.00],
    ['name' => 'Cocoa', 'cat' => 'Chocolate', 'qty' => 0.48, 'unit' => 'Kilogramos (kg)', 'cost' => 75.00],
    ['name' => 'Chocolate en barra', 'cat' => 'Chocolate', 'qty' => 20.00, 'unit' => 'Kilogramos (kg)', 'cost' => 50.00],
    ['name' => 'Azúcar blanca', 'cat' => 'Secos', 'qty' => 20.18, 'unit' => 'Kilogramos (kg)', 'cost' => 6.00],
    ['name' => 'Esencia de coco', 'cat' => 'Liquido', 'qty' => 0.25, 'unit' => 'Litros (L)', 'cost' => 10.00],
    ['name' => 'Aceite', 'cat' => 'Liquido', 'qty' => 4.95, 'unit' => 'Litros (L)', 'cost' => 17.00],
    ['name' => 'Leche pil', 'cat' => 'Liquido', 'qty' => 30.00, 'unit' => 'Litros (L)', 'cost' => 9.00],
    ['name' => 'Leche deslactosada', 'cat' => 'Leche', 'qty' => 12.00, 'unit' => 'Litros (L)', 'cost' => 9.90],
    ['name' => 'Crema de leche', 'cat' => 'Leche', 'qty' => 0, 'unit' => 'Litros (L)', 'cost' => 45.50],
    ['name' => 'Leche light', 'cat' => 'Leche', 'qty' => 10.00, 'unit' => 'Litros (L)', 'cost' => 9.50],
    ['name' => 'Leche evaporada', 'cat' => 'Leche', 'qty' => 4.00, 'unit' => 'Litros (L)', 'cost' => 40.50],
    ['name' => 'Leche condensada', 'cat' => 'Leche', 'qty' => 11.85, 'unit' => 'Litros (L)', 'cost' => 31.90],
    ['name' => 'Sal', 'cat' => 'Secos', 'qty' => 14.77, 'unit' => 'Kilogramos (kg)', 'cost' => 2.00],
    ['name' => 'Colorante rojo', 'cat' => 'Liquido', 'qty' => 1.00, 'unit' => 'Litros (L)', 'cost' => 550.00],
    ['name' => 'Zumo de limón', 'cat' => 'Liquido', 'qty' => 98.72, 'unit' => 'Kilogramos (kg)', 'cost' => 50.00],
    ['name' => 'Frutilla', 'cat' => 'General', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 15.00],
    ['name' => 'Arándanos', 'cat' => 'General', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 120.00],
    ['name' => 'Frambuesas', 'cat' => 'General', 'qty' => 8.20, 'unit' => 'Kilogramos (kg)', 'cost' => 65.00],
    ['name' => 'Maracuyá', 'cat' => 'General', 'qty' => 10.00, 'unit' => 'Kilogramos (kg)', 'cost' => 28.00],
    ['name' => 'Queso crema', 'cat' => 'Lacteos', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 93.00],
    ['name' => 'Coco rallado húmedo', 'cat' => 'Secos', 'qty' => 1.00, 'unit' => 'Kilogramos (kg)', 'cost' => 70.00],
    ['name' => 'Gelatina de fresa', 'cat' => 'Secos', 'qty' => 60.00, 'unit' => 'Litros (L)', 'cost' => 30.00],
    ['name' => 'Gelatina sin sabor', 'cat' => 'Secos', 'qty' => 1.00, 'unit' => 'Kilogramos (kg)', 'cost' => 125.00],
    ['name' => 'Maní', 'cat' => 'General', 'qty' => 5.00, 'unit' => 'Kilogramos (kg)', 'cost' => 30.00],
    ['name' => 'Café iguazú', 'cat' => 'Secos', 'qty' => 1.20, 'unit' => 'Kilogramos (kg)', 'cost' => 450.00],
    ['name' => 'Oreo', 'cat' => 'General', 'qty' => 2.90, 'unit' => 'Litros (L)', 'cost' => 97.00],
    ['name' => 'Vinagre', 'cat' => 'Liquido', 'qty' => 1.00, 'unit' => 'Litros (L)', 'cost' => 15.00],
    ['name' => 'Agua', 'cat' => 'Liquido', 'qty' => 1000.00, 'unit' => 'Litros (L)', 'cost' => 0.20],
    ['name' => 'Ralladura de limón', 'cat' => 'General', 'qty' => 300.00, 'unit' => 'Kilogramos (kg)', 'cost' => 150.00],
    ['name' => 'Leche en polvo', 'cat' => 'Leche', 'qty' => 6.00, 'unit' => 'Litros (L)', 'cost' => 90.00],
    ['name' => 'Manjar', 'cat' => '12', 'qty' => 0, 'unit' => 'Kilogramos (kg)', 'cost' => 0.00],
    ['name' => 'Pistacho pelado', 'cat' => 'Secos', 'qty' => 250.00, 'unit' => 'Gramos (g)', 'cost' => 480.00],
    ['name' => 'Pasta de pistacho', 'cat' => 'Liquido', 'qty' => 500.00, 'unit' => 'Gramos (g)', 'cost' => 210.00],
    ['name' => 'Expreso BV', 'cat' => 'Secos', 'qty' => 3.00, 'unit' => 'Kilogramos (kg)', 'cost' => 150.00],
    ['name' => 'Yemas', 'cat' => 'Liquido', 'qty' => 100.00, 'unit' => 'Unidades (uds)', 'cost' => 0.45],
    ['name' => 'Claras', 'cat' => 'Liquido', 'qty' => 100.00, 'unit' => 'Unidades (uds)', 'cost' => 0.45],
];

// Clean negative quantities to 0 as negative physical stock doesn't make sense logically for initial import
DB::beginTransaction();
try {
    foreach ($items as $item) {
        $catId = getCategory($item['cat'], $companyId);
        $unitId = getUnit($item['unit']);
        
        if (!$unitId) {
            $unit = DB::table('units')->first();
            if ($unit) {
                $unitId = $unit->id;
            } else {
                $unitId = (string) Str::uuid();
                DB::table('units')->insert([
                    'id' => $unitId,
                    'company_id' => $companyId,
                    'name' => 'Unidad',
                    'abbreviation' => 'un',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $prodId = (string) Str::uuid();
        DB::table('products')->insert([
            'id' => $prodId,
            'company_id' => $companyId,
            'category_id' => $catId,
            'base_unit_id' => $unitId,
            'brand_id' => $brandId,
            'name' => $item['name'],
            'type' => 'physical',
            'product_type' => 'RawMaterial', // Key difference to identify them as insumos
            'base_price' => 0, // Usually raw materials are not sold
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $varId = (string) Str::uuid();
        DB::table('variants')->insert([
            'id' => $varId,
            'product_id' => $prodId,
            'name' => 'Default',
            'sku' => 'INS-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $item['name']), 0, 5)) . '-' . rand(100,999),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($branchId) {
            DB::table('stock_levels')->insert([
                'id' => (string) Str::uuid(),
                'warehouse_id' => $branchId,
                'variant_id' => $varId,
                'quantity_on_hand' => max(0, $item['qty']), // Import 0 for negatives to start fresh
                'average_unit_cost' => $item['cost'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
    DB::commit();
    echo "Successfully imported " . count($items) . " items!\n";
} catch (\Exception $e) {
    DB::rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
