<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add raw_material type to products
        Schema::table('products', function (Blueprint $table) {
            $table->string('type', 50)->default('physical')->change();
        });
    }

    public function down(): void
    {
        // Not easily reversible, but we can leave it empty
    }
};
