<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->time('work_start_time')->nullable()->after('photo_url');
            $table->time('work_end_time')->nullable()->after('work_start_time');
            $table->unsignedSmallInteger('punctuality_tolerance_minutes')->default(10)->after('work_end_time');
        });

        Schema::table('employee_attendance', function (Blueprint $table) {
            $table->unsignedInteger('stars_earned')->default(0)->after('status');
            $table->string('check_in_source', 20)->default('qr')->after('stars_earned');
            $table->timestamp('offline_captured_at')->nullable()->after('check_in_source');
            $table->string('sync_status', 20)->default('synced')->after('offline_captured_at');
            $table->string('site_token', 100)->nullable()->after('sync_status');
        });

        Schema::table('customer_ratings', function (Blueprint $table) {
            $table->unsignedTinyInteger('attention_stars')->nullable()->after('rating');
            $table->unsignedTinyInteger('speed_stars')->nullable()->after('attention_stars');
            $table->unsignedTinyInteger('presentation_stars')->nullable()->after('speed_stars');
        });
    }

    public function down(): void
    {
        Schema::table('customer_ratings', function (Blueprint $table) {
            $table->dropColumn(['attention_stars', 'speed_stars', 'presentation_stars']);
        });
        Schema::table('employee_attendance', function (Blueprint $table) {
            $table->dropColumn(['stars_earned', 'check_in_source', 'offline_captured_at', 'sync_status', 'site_token']);
        });
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropColumn(['work_start_time', 'work_end_time', 'punctuality_tolerance_minutes']);
        });
    }
};
