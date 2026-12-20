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
        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('gateway_name'); // razorpay, phonepe, paytm
            $table->boolean('is_active')->default(false);
            $table->boolean('is_default')->default(false);
            $table->longText('credentials'); // api_key, secret_key, merchant_id, etc.
            $table->string('webhook_secret')->nullable();
            $table->timestamps();
            
            $table->unique(['company_id', 'gateway_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_settings');
    }
};
