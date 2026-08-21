<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Añadir campos a employee_profiles
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->string('job_title')->nullable()->after('user_id'); // e.g. Pastelera, Cajera
            $table->string('photo_url')->nullable()->after('job_title');
        });

        // 2. Modificar daily_tasks para asignación específica y recurrencia
        Schema::table('daily_tasks', function (Blueprint $table) {
            $table->uuid('assigned_to_user_id')->nullable()->after('company_id');
            $table->string('recurrence')->nullable()->after('description'); // e.g. 'daily', 'weekly', 'none'
            
            $table->foreign('assigned_to_user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // 3. Crear tabla employee_payments
        Schema::create('employee_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('company_id');
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('concept'); // e.g. Sueldo, Adelanto, Bono
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_payments');
        
        Schema::table('daily_tasks', function (Blueprint $table) {
            $table->dropForeign(['assigned_to_user_id']);
            $table->dropColumn(['assigned_to_user_id', 'recurrence']);
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropColumn(['job_title', 'photo_url']);
        });
    }
};
