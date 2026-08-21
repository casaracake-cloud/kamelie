<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $assign = static function (string $category, string $needle): void {
            DB::table('products')
                ->where('product_type', '!=', 'RawMaterial')
                ->whereRaw('LOWER(name) LIKE ?', ['%' . $needle . '%'])
                ->update(['production_category' => $category]);
        };

        $assign('Masas', 'masa');
        $assign('Galletas', 'galleta');
        $assign('Brownies', 'brownie');
        $assign('Brownies', 'blondie');
        $assign('Brownies', 'brauli');
        $assign('Bizcochuelos', 'bizcochuelo');
        $assign('Tortas', 'torta');
        $assign('Toppings y rellenos', 'topping');
    }

    public function down(): void
    {
        // The category column remains; only the automatic classification is reverted.
    }
};
