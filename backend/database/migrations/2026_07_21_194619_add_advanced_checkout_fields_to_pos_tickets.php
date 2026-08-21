<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_tickets', function (Blueprint $table) {
            $table->string('sales_channel')->default('Store')->after('status'); // Store, PedidosYa, Yango, Web
            $table->string('advertising_source')->nullable()->after('sales_channel'); // Facebook, TikTok, Referral
            $table->decimal('mixed_cash_amount', 10, 2)->default(0)->after('payment_method');
            $table->decimal('mixed_qr_amount', 10, 2)->default(0)->after('mixed_cash_amount');
        });
    }

    public function down(): void
    {
        Schema::table('pos_tickets', function (Blueprint $table) {
            $table->dropColumn(['sales_channel', 'advertising_source', 'mixed_cash_amount', 'mixed_qr_amount']);
        });
    }
};
