<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Purchase Orders
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('supplier_id');
            $table->string('number', 50);
            $table->string('status', 50)->default('Draft');
            $table->string('currency', 3)->default('USD');
            $table->decimal('total_amount', 15, 4)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'number']);
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('restrict');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('restrict');
        });

        // 1.1 Purchase Order Lines
        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('purchase_order_id');
            $table->uuid('variant_id');
            $table->decimal('quantity_ordered', 15, 4);
            $table->decimal('unit_price', 15, 4);
            $table->decimal('quantity_received', 15, 4)->default(0);
            $table->timestamps();

            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->onDelete('cascade');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });

        // 2. Purchase Receipts
        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('purchase_order_id');
            $table->uuid('warehouse_id');
            $table->string('number', 50);
            $table->string('supplier_reference_doc', 100)->nullable();
            $table->string('status', 50)->default('Draft');
            $table->timestamps();

            $table->unique(['company_id', 'number']);
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('restrict');
            $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->onDelete('restrict');
            $table->foreign('warehouse_id')->references('id')->on('branches')->onDelete('restrict');
        });

        // 2.1 Purchase Receipt Lines
        Schema::create('purchase_receipt_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('purchase_receipt_id');
            $table->uuid('variant_id');
            $table->decimal('quantity_received', 15, 4);
            $table->timestamps();

            $table->foreign('purchase_receipt_id')->references('id')->on('purchase_receipts')->onDelete('cascade');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_receipt_lines');
        Schema::dropIfExists('purchase_receipts');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
    }
};
