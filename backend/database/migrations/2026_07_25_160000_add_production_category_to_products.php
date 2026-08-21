<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('production_category', 50)->default('Otros');
        });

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
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('production_category');
        });
    }
};
