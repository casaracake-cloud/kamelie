<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->string('payment_frequency', 20)->default('monthly')->after('punctuality_tolerance_minutes');
            $table->decimal('base_pay_rate', 12, 2)->default(0)->after('payment_frequency');
            $table->json('work_days')->nullable()->after('base_pay_rate');
        });

        Schema::table('employee_payments', function (Blueprint $table) {
            $table->date('payroll_period')->nullable()->after('payment_date');
            $table->index(['company_id', 'user_id', 'payroll_period'], 'employee_payments_payroll_period_index');
        });

        // La política de Kamelie no permite una tolerancia mayor a cinco minutos.
        DB::table('employee_profiles')->where('punctuality_tolerance_minutes', '>', 5)->update(['punctuality_tolerance_minutes' => 5]);
    }

    public function down(): void
    {
        Schema::table('employee_payments', function (Blueprint $table) {
            $table->dropIndex('employee_payments_payroll_period_index');
            $table->dropColumn('payroll_period');
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropColumn(['payment_frequency', 'base_pay_rate', 'work_days']);
        });
    }
};
