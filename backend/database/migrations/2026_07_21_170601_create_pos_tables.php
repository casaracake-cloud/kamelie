<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('branch_id');
            $table->uuid('cash_session_id')->nullable(); // Vinculado a la caja abierta de la vendedora
            $table->uuid('vendor_id'); // La vendedora que hizo la venta
            $table->string('ticket_number', 50);
            $table->string('status', 50)->default('Paid'); // Paid, Refunded
            $table->string('payment_method', 50)->default('Cash'); // Cash, QR, Card
            $table->decimal('total_amount', 15, 4)->default(0);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('restrict');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('restrict');
            $table->foreign('cash_session_id')->references('id')->on('cash_sessions')->onDelete('restrict');
        });

        Schema::create('pos_ticket_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('pos_ticket_id');
            $table->uuid('product_id')->nullable(); // Si manejamos inventario por producto base
            $table->uuid('variant_id')->nullable(); // Si manejamos por variante
            $table->string('product_name');
            $table->decimal('quantity', 15, 4);
            $table->decimal('unit_price', 15, 4);
            $table->decimal('subtotal', 15, 4);
            $table->timestamps();

            $table->foreign('pos_ticket_id')->references('id')->on('pos_tickets')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_ticket_lines');
        Schema::dropIfExists('pos_tickets');
    }
};
