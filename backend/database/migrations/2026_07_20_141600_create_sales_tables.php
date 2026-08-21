<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Sales Orders
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('customer_id');
            $table->string('number', 50);
            $table->string('status', 50)->default('Draft');
            $table->string('currency', 3)->default('USD');
            $table->decimal('total_amount', 15, 4)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'number']);
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('restrict');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('restrict');
        });

        // 1.1 Sales Order Lines
        Schema::create('sales_order_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sales_order_id');
            $table->uuid('variant_id');
            $table->decimal('quantity_ordered', 15, 4);
            $table->decimal('unit_price', 15, 4);
            $table->decimal('quantity_shipped', 15, 4)->default(0);
            $table->uuid('reservation_id')->nullable();
            $table->timestamps();

            $table->foreign('sales_order_id')->references('id')->on('sales_orders')->onDelete('cascade');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });

        // 2. Sales Shipments
        Schema::create('sales_shipments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('sales_order_id');
            $table->uuid('warehouse_id');
            $table->string('number', 50);
            $table->string('status', 50)->default('Draft');
            $table->timestamps();

            $table->unique(['company_id', 'number']);
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('restrict');
            $table->foreign('sales_order_id')->references('id')->on('sales_orders')->onDelete('restrict');
            $table->foreign('warehouse_id')->references('id')->on('branches')->onDelete('restrict');
        });

        // 2.1 Sales Shipment Lines
        Schema::create('sales_shipment_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sales_shipment_id');
            $table->uuid('variant_id');
            $table->decimal('quantity_shipped', 15, 4);
            $table->timestamps();

            $table->foreign('sales_shipment_id')->references('id')->on('sales_shipments')->onDelete('cascade');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_shipment_lines');
        Schema::dropIfExists('sales_shipments');
        Schema::dropIfExists('sales_order_lines');
        Schema::dropIfExists('sales_orders');
    }
};
