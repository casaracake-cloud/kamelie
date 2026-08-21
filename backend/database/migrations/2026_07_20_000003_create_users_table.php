<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('identity_id');
            $table->uuid('company_id');
            $table->uuid('role_id');
            
            $table->string('first_name');
            $table->string('last_name');
            $table->string('status')->default('active'); // active / inactive

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('identity_id')->references('id')->on('identities')->cascadeOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();

            // Un identity solo puede estar asociado a una misma empresa una vez
            $table->unique(['identity_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
