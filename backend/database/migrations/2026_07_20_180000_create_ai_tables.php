<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('user_id');
            $table->string('title', 255)->default('Nueva Conversación');
            $table->string('status', 50)->default('Active'); // Active, Closed
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('ai_chat_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('session_id');
            $table->string('role', 50); // user, assistant, system
            $table->text('content');
            $table->string('skill_used', 100)->nullable();
            $table->timestamps();
            
            $table->foreign('session_id')->references('id')->on('ai_chat_sessions')->onDelete('cascade');
        });

        Schema::create('ai_token_audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->uuid('user_id');
            $table->uuid('session_id')->nullable();
            $table->string('provider', 100);
            $table->string('model', 100);
            $table->integer('prompt_tokens');
            $table->integer('completion_tokens');
            $table->integer('total_tokens');
            $table->decimal('estimated_cost', 10, 6)->default(0);
            $table->integer('response_time_ms');
            $table->timestamps();
            
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            // Allow null session_id in case it's a background API call not tied to a chat session
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_token_audits');
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_chat_sessions');
    }
};
