<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('customer_id')->unique(); // 1:1 with Customers bounded context
            $table->string('preferred_channel', 50)->nullable();
            $table->string('preferred_payment_method', 50)->nullable();
            $table->string('customer_segment', 50)->default('New'); // New, Frequent, VIP, Inactive
            $table->integer('loyalty_level')->default(1);
            $table->text('notes')->nullable();
            
            // Statistics
            $table->dateTime('last_purchase_date')->nullable();
            $table->integer('total_purchases')->default(0);
            $table->decimal('total_spent', 15, 4)->default(0);
            $table->decimal('average_ticket', 15, 4)->default(0);
            $table->string('status', 50)->default('Active');
            
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });

        Schema::create('customer_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_profile_id');
            $table->string('preference_type', 100);
            $table->string('value', 255);
            $table->timestamps();
            
            $table->foreign('customer_profile_id')->references('id')->on('customer_profiles')->onDelete('cascade');
        });

        Schema::create('customer_tags', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_profile_id');
            $table->string('tag_name', 100);
            $table->timestamps();
            
            $table->foreign('customer_profile_id')->references('id')->on('customer_profiles')->onDelete('cascade');
            $table->unique(['customer_profile_id', 'tag_name']);
        });

        Schema::create('customer_important_dates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_profile_id');
            $table->date('date');
            $table->string('description', 255);
            $table->timestamps();
            
            $table->foreign('customer_profile_id')->references('id')->on('customer_profiles')->onDelete('cascade');
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_profile_id');
            $table->text('note');
            $table->timestamps();
            
            $table->foreign('customer_profile_id')->references('id')->on('customer_profiles')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('customer_important_dates');
        Schema::dropIfExists('customer_tags');
        Schema::dropIfExists('customer_preferences');
        Schema::dropIfExists('customer_profiles');
    }
};
