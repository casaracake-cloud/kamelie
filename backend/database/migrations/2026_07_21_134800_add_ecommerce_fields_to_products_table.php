<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('image_url')->nullable()->after('description');
            $table->decimal('base_price', 15, 4)->default(0)->after('image_url');
            $table->boolean('is_published')->default(false)->after('base_price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['description', 'image_url', 'base_price', 'is_published']);
        });
    }
};
