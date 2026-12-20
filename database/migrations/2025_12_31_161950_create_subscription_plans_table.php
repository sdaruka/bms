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
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Trial, Monthly, Quarterly, Yearly
            $table->string('billing_cycle'); // trial, monthly, quarterly, yearly
            $table->decimal('base_price', 10, 2)->default(0);
            $table->integer('discount_percent')->default(0);
            $table->decimal('final_price', 10, 2)->default(0);
            $table->json('features'); // order_limit, ai_measurement, whatsapp, priority_support
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
