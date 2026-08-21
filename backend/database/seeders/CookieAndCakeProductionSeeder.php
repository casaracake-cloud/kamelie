<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CookieAndCakeProductionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // We assume a company exists
        $companyId = DB::table('companies')->first()->id ?? null;
        if (!$companyId) {
            $companyId = (string) Str::uuid();
            DB::table('companies')->insert([
                'id' => $companyId,
                'name' => 'Kamelie Bakery',
                'tax_identifier' => '123456789',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 1. Create Units
        $unitKg = (string) Str::uuid();
        $unitUnidad = (string) Str::uuid();
        DB::table('units')->insert([
            ['id' => $unitKg, 'company_id' => $companyId, 'name' => 'Kilogramo', 'abbreviation' => 'kg', 'created_at' => now(), 'updated_at' => now()],
            ['id' => $unitUnidad, 'company_id' => $companyId, 'name' => 'Unidad', 'abbreviation' => 'u', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 2. Create Ingredients
        $harinaId = (string) Str::uuid();
        $huevoId = (string) Str::uuid();
        $chocoId = (string) Str::uuid();
        $manteId = (string) Str::uuid();
        
        DB::table('products')->insert([
            ['id' => $harinaId, 'company_id' => $companyId, 'name' => 'Harina', 'type' => 'physical', 'base_unit_id' => $unitKg, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $huevoId, 'company_id' => $companyId, 'name' => 'Huevo', 'type' => 'physical', 'base_unit_id' => $unitUnidad, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $chocoId, 'company_id' => $companyId, 'name' => 'Chocolate', 'type' => 'physical', 'base_unit_id' => $unitKg, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $manteId, 'company_id' => $companyId, 'name' => 'Mantequilla', 'type' => 'physical', 'base_unit_id' => $unitKg, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 3. Create Semi-Finished Products (Masa, Topping)
        $masaGalletaId = (string) Str::uuid();
        $masaTortaId = (string) Str::uuid();
        $toppingFresaId = (string) Str::uuid();

        DB::table('products')->insert([
            ['id' => $masaGalletaId, 'company_id' => $companyId, 'name' => 'Masa Congelada de Galleta (Bolitas)', 'type' => 'physical', 'base_unit_id' => $unitUnidad, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $masaTortaId, 'company_id' => $companyId, 'name' => 'Masa de Torta Congelada (Bizcocho)', 'type' => 'physical', 'base_unit_id' => $unitUnidad, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $toppingFresaId, 'company_id' => $companyId, 'name' => 'Topping de Fresa', 'type' => 'physical', 'base_unit_id' => $unitKg, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 4. Create Final Products (Galleta Horneada, Torta Entera, Porcion de Torta)
        $galletaHorneadaId = (string) Str::uuid();
        $tortaEnteraId = (string) Str::uuid();
        $porcionTortaId = (string) Str::uuid();
        
        DB::table('products')->insert([
            ['id' => $galletaHorneadaId, 'company_id' => $companyId, 'name' => 'Galleta Choco Horneada', 'type' => 'physical', 'base_unit_id' => $unitUnidad, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $tortaEnteraId, 'company_id' => $companyId, 'name' => 'Torta de Fresa (Entera)', 'type' => 'physical', 'base_unit_id' => $unitUnidad, 'created_at' => now(), 'updated_at' => now()],
            ['id' => $porcionTortaId, 'company_id' => $companyId, 'name' => 'Porción de Torta de Fresa', 'type' => 'physical', 'base_unit_id' => $unitUnidad, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Output info for the user
        echo "Ejemplo de producción creado en Base de Datos:\n";
        echo "- Ingredientes: Harina, Huevo, Chocolate, Mantequilla\n";
        echo "- Productos Intermedios: Masa Congelada Galleta, Masa Torta Congelada, Topping Fresa\n";
        echo "- Productos Finales (Para la Cajera): Galleta Horneada, Torta Entera, Porción de Torta\n";
    }
}
