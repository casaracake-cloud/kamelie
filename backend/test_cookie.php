<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Catalog\Infrastructure\Models\CategoryModel;
use App\Modules\Catalog\Infrastructure\Models\BrandModel;
use App\Modules\Catalog\Infrastructure\Models\UnitModel;
use App\Modules\Production\Infrastructure\Models\RecipeModel;
use App\Modules\Production\Infrastructure\Models\RecipeIngredientModel;
use Illuminate\Support\Str;

$companyId = '00000000-0000-0000-0000-000000000001';

// Get or Create Units
$unitKg = UnitModel::firstOrCreate(
    ['abbreviation' => 'kg', 'company_id' => $companyId],
    ['id' => Str::uuid(), 'name' => 'Kilogramo']
);
$unitUn = UnitModel::firstOrCreate(
    ['abbreviation' => 'un', 'company_id' => $companyId],
    ['id' => Str::uuid(), 'name' => 'Unidad']
);

// Get or Create Categories
$catInsumo = CategoryModel::firstOrCreate(
    ['name' => 'Insumos', 'company_id' => $companyId],
    ['id' => Str::uuid()]
);
$catProdTerminado = CategoryModel::firstOrCreate(
    ['name' => 'Productos Terminados', 'company_id' => $companyId],
    ['id' => Str::uuid()]
);

// Get or Create Brand
$brand = BrandModel::firstOrCreate(
    ['name' => 'Kamelie Bakery', 'company_id' => $companyId],
    ['id' => Str::uuid()]
);

// Create Products (Ingredients)
$harina = ProductModel::firstOrCreate(['name' => 'Harina de Trigo', 'company_id' => $companyId], [
    'id' => Str::uuid(), 'type' => 'physical', 'category_id' => $catInsumo->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitKg->id
]);
$huevo = ProductModel::firstOrCreate(['name' => 'Huevo', 'company_id' => $companyId], [
    'id' => Str::uuid(), 'type' => 'physical', 'category_id' => $catInsumo->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitUn->id
]);
$mantequilla = ProductModel::firstOrCreate(['name' => 'Mantequilla', 'company_id' => $companyId], [
    'id' => Str::uuid(), 'type' => 'physical', 'category_id' => $catInsumo->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitKg->id
]);
$chocolate = ProductModel::firstOrCreate(['name' => 'Chocolate Chips', 'company_id' => $companyId], [
    'id' => Str::uuid(), 'type' => 'physical', 'category_id' => $catInsumo->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitKg->id
]);

// Create Intermediate Product
$masaCongelada = ProductModel::firstOrCreate(['name' => 'Masa de Galleta Congelada', 'company_id' => $companyId], [
    'id' => Str::uuid(), 'type' => 'physical', 'category_id' => $catInsumo->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitUn->id
]);

// Create Final Product
$galletaHorneada = ProductModel::firstOrCreate(['name' => 'Galleta Chocochips Horneada', 'company_id' => $companyId], [
    'id' => Str::uuid(), 'type' => 'physical', 'category_id' => $catProdTerminado->id, 'brand_id' => $brand->id, 'base_unit_id' => $unitUn->id
]);

// --- Create BOM for Masa Congelada (Yields 100 un) ---
$bomMasa = RecipeModel::firstOrCreate(['product_id' => $masaCongelada->id, 'company_id' => $companyId], [
    'id' => Str::uuid(), 'name' => 'Receta Masa de Galletas', 'yield_quantity' => 100, 'is_active' => true, 'instructions' => 'Mezclar y congelar', 'prep_time_minutes' => 60
]);
if ($bomMasa->wasRecentlyCreated) {
    RecipeIngredientModel::create(['id' => Str::uuid(), 'recipe_id' => $bomMasa->id, 'ingredient_product_id' => $harina->id, 'quantity' => 2, 'unit_id' => $unitKg->id]);
    RecipeIngredientModel::create(['id' => Str::uuid(), 'recipe_id' => $bomMasa->id, 'ingredient_product_id' => $huevo->id, 'quantity' => 10, 'unit_id' => $unitUn->id]);
    RecipeIngredientModel::create(['id' => Str::uuid(), 'recipe_id' => $bomMasa->id, 'ingredient_product_id' => $mantequilla->id, 'quantity' => 1, 'unit_id' => $unitKg->id]);
    RecipeIngredientModel::create(['id' => Str::uuid(), 'recipe_id' => $bomMasa->id, 'ingredient_product_id' => $chocolate->id, 'quantity' => 0.5, 'unit_id' => $unitKg->id]);
}

// --- Create BOM for Galleta Horneada (Yields 1 un) ---
$bomGalleta = RecipeModel::firstOrCreate(['product_id' => $galletaHorneada->id, 'company_id' => $companyId], [
    'id' => Str::uuid(), 'name' => 'Horneado de Galleta', 'yield_quantity' => 1, 'is_active' => true, 'instructions' => 'Hornear 15 min', 'prep_time_minutes' => 15
]);
if ($bomGalleta->wasRecentlyCreated) {
    RecipeIngredientModel::create(['id' => Str::uuid(), 'recipe_id' => $bomGalleta->id, 'ingredient_product_id' => $masaCongelada->id, 'quantity' => 1, 'unit_id' => $unitUn->id]);
}

echo "¡Ejemplo de Galleta creado con éxito!\n";
