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
        Schema::create('ai_model_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('model_name'); // e.g. 'nvidia-pose-estimation', 'mediapipe', 'yolov8-pose'
            $table->string('model_provider'); // e.g. 'nvidia-nim', 'self-hosted', 'mock'
            $table->string('image_path'); // path to uploaded image
            $table->string('image_url'); // public URL to the image
            $table->json('input_parameters')->nullable(); // parameters sent to the model
            $table->json('raw_response')->nullable(); // raw response from the model
            $table->json('extracted_data')->nullable(); // parsed/extracted measurements or data
            $table->decimal('confidence_score', 5, 2)->nullable(); // overall confidence
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->integer('processing_time_ms')->nullable(); // time taken by the model
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['model_name', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_model_tests');
    }
};
