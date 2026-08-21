<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->integer('stars_accumulated')->default(0);
            $table->string('qr_slug', 50)->unique()->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->timestamp('check_in_time')->nullable();
            $table->timestamp('check_out_time')->nullable();
            $table->string('status')->default('on_time'); // on_time, late
            $table->integer('stars_earned')->default(0);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('daily_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('title');
            $table->string('description')->nullable();
            $table->integer('reward_stars')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });

        Schema::create('task_completions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('daily_task_id');
            $table->uuid('user_id');
            $table->date('completed_date');
            $table->timestamps();

            $table->foreign('daily_task_id')->references('id')->on('daily_tasks')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            $table->unique(['daily_task_id', 'user_id', 'completed_date'], 'task_comp_unique');
        });

        Schema::create('customer_ratings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->comment('The vendor being rated');
            $table->integer('rating')->default(5);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_ratings');
        Schema::dropIfExists('task_completions');
        Schema::dropIfExists('daily_tasks');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employee_profiles');
    }
};
