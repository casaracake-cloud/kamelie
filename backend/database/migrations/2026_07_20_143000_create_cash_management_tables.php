<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('branch_id');
            $table->uuid('point_of_sale_id')->nullable();
            $table->uuid('cash_register_id');
            $table->uuid('opened_by');
            $table->dateTime('opened_at');
            $table->uuid('closed_by')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->decimal('opening_balance', 15, 4);
            $table->decimal('closing_balance', 15, 4)->default(0);
            $table->decimal('expected_balance', 15, 4);
            $table->decimal('difference', 15, 4)->default(0);
            $table->string('status', 50)->default('Open');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('restrict');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('restrict');
            // Assuming we have users table mapping to opened_by/closed_by, omitting strict FKs for simplicity in V1
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('cash_session_id');
            $table->string('movement_type', 50);
            $table->decimal('amount', 15, 4);
            $table->string('payment_method', 50);
            $table->string('reference_type', 50)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->string('reference_number', 50)->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->foreign('cash_session_id')->references('id')->on('cash_sessions')->onDelete('cascade');
        });

        Schema::create('cash_counts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('cash_session_id');
            $table->decimal('counted_amount', 15, 4);
            $table->decimal('expected_amount', 15, 4);
            $table->decimal('difference', 15, 4);
            $table->text('observations')->nullable();
            $table->uuid('created_by');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->foreign('cash_session_id')->references('id')->on('cash_sessions')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_counts');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_sessions');
    }
};
