<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storefront_settings', function (Blueprint $table) {
            $table->id();
            $table->uuid('company_id')->unique();
            $table->string('hero_title')->default('Dulces momentos, hechos para ti');
            $table->text('hero_subtitle')->nullable();
            $table->string('hero_button_label')->default('Ver productos');
            $table->string('hero_image_url')->nullable();
            $table->string('whatsapp_number', 30)->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_settings');
    }
};
