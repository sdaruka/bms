<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g. 'OpenAI', 'Google Gemini', 'NVIDIA NIM'
            $table->string('provider_key')->unique(); // e.g. 'openai', 'gemini', 'nvidia'
            $table->string('base_url')->nullable(); // API base URL
            $table->text('api_key')->nullable(); // encrypted API key
            $table->boolean('is_active')->default(true);
            $table->text('default_models')->nullable(); // JSON array of default model names
            $table->timestamps();

            $table->index('provider_key');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};
