<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Stock Levels (Saldos por Depósito)
        Schema::create('stock_levels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('warehouse_id');
            $table->uuid('variant_id');
            $table->decimal('quantity_on_hand', 15, 4)->default(0);
            $table->decimal('quantity_reserved', 15, 4)->default(0);
            $table->decimal('average_unit_cost', 15, 4)->default(0);
            $table->timestamps();

            $table->unique(['warehouse_id', 'variant_id']);
            $table->foreign('warehouse_id')->references('id')->on('branches')->onDelete('restrict'); // Assuming warehouse is mapped in branches/locations
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });

        // 2. Stock Movements (Kárdex Inmutable)
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('warehouse_id');
            $table->uuid('variant_id');
            $table->string('type', 50); // e.g. PURCHASE_RECEIPT, SALE_ISSUE
            $table->decimal('quantity', 15, 4); // positive or negative
            $table->decimal('unit_cost', 15, 4);
            
            // Context Reference
            $table->string('reference_type', 50)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->string('reference_number', 50)->nullable();
            
            $table->uuid('transfer_id')->nullable(); // Links two movements if it's a transfer

            $table->timestamp('created_at')->useCurrent();
            // NO updated_at, NO deleted_at -> Inmutable table

            $table->foreign('warehouse_id')->references('id')->on('branches')->onDelete('restrict');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });

        // 3. Stock Reservations
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('warehouse_id');
            $table->uuid('variant_id');
            $table->decimal('quantity', 15, 4);
            
            // Context Reference
            $table->string('reference_type', 50);
            $table->uuid('reference_id');
            $table->string('reference_number', 50);
            
            $table->string('status', 50)->default('Pending'); // Pending, Confirmed, Released, Cancelled
            $table->timestamps();

            $table->foreign('warehouse_id')->references('id')->on('branches')->onDelete('restrict');
            $table->foreign('variant_id')->references('id')->on('variants')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
    }
};
