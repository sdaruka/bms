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
        Schema::table('ai_model_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_model_tests', 'company_id')) {
                $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('cascade')->after('user_id');
            }
            if (!Schema::hasColumn('ai_model_tests', 'model_name')) {
                $table->string('model_name')->after('company_id');
            }
            if (!Schema::hasColumn('ai_model_tests', 'model_provider')) {
                $table->string('model_provider')->after('model_name');
            }
            if (!Schema::hasColumn('ai_model_tests', 'image_path')) {
                $table->string('image_path')->after('model_provider');
            }
            if (!Schema::hasColumn('ai_model_tests', 'image_url')) {
                $table->string('image_url')->after('image_path');
            }
            if (!Schema::hasColumn('ai_model_tests', 'input_parameters')) {
                $table->json('input_parameters')->nullable()->after('image_url');
            }
            if (!Schema::hasColumn('ai_model_tests', 'raw_response')) {
                $table->json('raw_response')->nullable()->after('input_parameters');
            }
            if (!Schema::hasColumn('ai_model_tests', 'extracted_data')) {
                $table->json('extracted_data')->nullable()->after('raw_response');
            }
            if (!Schema::hasColumn('ai_model_tests', 'confidence_score')) {
                $table->decimal('confidence_score', 5, 2)->nullable()->after('extracted_data');
            }
            if (!Schema::hasColumn('ai_model_tests', 'status')) {
                $table->enum('status', ['pending', 'completed', 'failed'])->default('pending')->after('confidence_score');
            }
            if (!Schema::hasColumn('ai_model_tests', 'error_message')) {
                $table->text('error_message')->nullable()->after('status');
            }
            if (!Schema::hasColumn('ai_model_tests', 'processing_time_ms')) {
                $table->integer('processing_time_ms')->nullable()->after('error_message');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_model_tests', function (Blueprint $table) {
            $table->dropColumn([
                'company_id',
                'model_name',
                'model_provider',
                'image_path',
                'image_url',
                'input_parameters',
                'raw_response',
                'extracted_data',
                'confidence_score',
                'status',
                'error_message',
                'processing_time_ms',
            ]);
        });
    }
};
