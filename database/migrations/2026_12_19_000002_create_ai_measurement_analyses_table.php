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
        Schema::create('ai_measurement_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('cascade');
            $table->foreignId('ai_provider_id')->nullable()->constrained('ai_providers')->onDelete('set null');
            $table->string('model_name')->nullable(); // e.g. 'gpt-4o', 'gemini-pro-vision'
            $table->json('image_paths'); // array of stored image paths (up to 4)
            $table->json('image_urls'); // array of public URLs
            $table->json('input_parameters')->nullable(); // parameters sent to the AI provider
            $table->json('raw_response')->nullable(); // raw AI response
            $table->json('extracted_measurements')->nullable(); // parsed measurements
            $table->decimal('confidence_score', 5, 2)->nullable(); // overall confidence
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->boolean('is_approved')->default(false); // admin/staff approved for order use
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['company_id', 'status']);
            $table->index('ai_provider_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_measurement_analyses');
    }
};
