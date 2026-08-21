<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_of_materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('product_id');
            $table->string('reference', 100);
            $table->integer('version')->default(1);
            $table->decimal('base_quantity', 15, 4)->default(1);
            $table->string('status', 50)->default('Draft');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->unique(['product_id', 'version']);
        });

        Schema::create('bom_components', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('bom_id');
            $table->uuid('product_id'); // Raw Material
            $table->decimal('quantity', 15, 4);
            $table->timestamps();

            $table->foreign('bom_id')->references('id')->on('bill_of_materials')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        Schema::create('manufacturing_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('bom_id');
            $table->uuid('product_id');
            $table->integer('bom_version');
            $table->decimal('planned_quantity', 15, 4);
            $table->decimal('actual_quantity', 15, 4)->default(0);
            $table->decimal('scrap_quantity', 15, 4)->default(0);
            $table->dateTime('scheduled_date');
            $table->string('status', 50)->default('Draft');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('bom_id')->references('id')->on('bill_of_materials')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        Schema::create('mo_components', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('manufacturing_order_id');
            $table->uuid('product_id');
            $table->decimal('quantity_required', 15, 4);
            $table->decimal('quantity_consumed', 15, 4)->default(0);
            $table->uuid('reservation_id')->nullable(); // Reference to Inventory
            $table->timestamps();

            $table->foreign('manufacturing_order_id')->references('id')->on('manufacturing_orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mo_components');
        Schema::dropIfExists('manufacturing_orders');
        Schema::dropIfExists('bom_components');
        Schema::dropIfExists('bill_of_materials');
    }
};
