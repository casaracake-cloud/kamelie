<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('tax_identifier')->unique();
            $table->string('status')->default('active');  // active | suspended
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();  // ADR-006: Soft Deletes

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
