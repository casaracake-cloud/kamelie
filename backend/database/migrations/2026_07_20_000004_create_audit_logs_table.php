<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Relación con el usuario que ejecutó la acción
            // No hacemos cascadeOnDelete porque queremos retener el log aunque se elimine al usuario
            $table->uuid('user_id')->nullable(); 
            
            $table->string('action'); // e.g. "COMPANY_CREATED"
            $table->string('entity_type'); // e.g. "Company"
            $table->uuid('entity_id');
            
            $table->jsonb('payload')->nullable(); // Guardar el estado antes/después
            $table->string('ip_address')->nullable();
            
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
