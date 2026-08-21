<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Programa de fidelización (uno por empresa)
        Schema::create('loyalty_programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('name')->default('Programa de Puntos');
            $table->decimal('default_points_per_dollar', 10, 2)->default(1); // Tasa por defecto
            $table->decimal('redemption_rate', 10, 2)->default(100); // Puntos necesarios por $1 de descuento
            $table->json('tiers')->default(json_encode([
                ['name' => 'Bronce', 'min_points' => 0, 'icon' => '🥉'],
                ['name' => 'Plata', 'min_points' => 501, 'icon' => '🥈'],
                ['name' => 'Oro', 'min_points' => 2001, 'icon' => '🥇'],
                ['name' => 'VIP', 'min_points' => 5001, 'icon' => '💎'],
            ]));
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->unique('company_id'); // Solo un programa por empresa
        });

        // Reglas de puntos flexibles (por producto, categoría, temporada)
        Schema::create('loyalty_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('program_id');
            $table->string('name'); // "Doble puntos en Pasteles", "Navidad 2x"
            $table->enum('type', ['product', 'category', 'global', 'minimum_amount']);
            $table->uuid('target_id')->nullable(); // product_id o category_id según type
            $table->decimal('multiplier', 5, 2)->default(1); // 2 = doble puntos, 3 = triple
            $table->decimal('bonus_points', 10, 2)->default(0); // Puntos fijos extra
            $table->decimal('min_amount', 15, 4)->nullable(); // Monto mínimo para aplicar
            $table->date('starts_at')->nullable(); // Temporada: fecha inicio
            $table->date('ends_at')->nullable(); // Temporada: fecha fin
            $table->integer('priority')->default(0); // Mayor prioridad = se aplica primero
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('program_id')->references('id')->on('loyalty_programs')->onDelete('cascade');
        });

        // Cuenta de puntos de cada cliente
        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_id');
            $table->uuid('program_id');
            $table->decimal('points_balance', 15, 2)->default(0);
            $table->decimal('lifetime_points', 15, 2)->default(0); // Total histórico (para niveles)
            $table->string('tier')->default('Bronce');
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('program_id')->references('id')->on('loyalty_programs')->onDelete('cascade');
            $table->unique(['customer_id', 'program_id']);
        });

        // Historial de movimientos de puntos
        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('account_id');
            $table->enum('type', ['earn', 'redeem', 'adjust', 'expire', 'bonus']);
            $table->decimal('points', 15, 2); // Positivo = ganó, Negativo = canjeó
            $table->decimal('balance_after', 15, 2); // Saldo después del movimiento
            $table->string('description');
            $table->uuid('order_id')->nullable(); // Referencia a la venta
            $table->uuid('created_by')->nullable(); // Quién lo hizo (cajera o sistema)
            $table->timestamps();

            $table->foreign('account_id')->references('id')->on('loyalty_accounts')->onDelete('cascade');
            $table->index('created_at');
        });

        // Login propio del cliente (separado del ERP)
        Schema::create('customer_auth', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_id');
            $table->uuid('company_id');
            $table->string('email')->unique();
            $table->string('password_hash');
            $table->string('phone', 50)->nullable();
            $table->date('birthday')->nullable();
            $table->string('avatar_url')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_auth');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('loyalty_rules');
        Schema::dropIfExists('loyalty_programs');
    }
};
