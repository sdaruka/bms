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
        Schema::create('salary_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('month_year'); // Format: YYYY-MM
            $table->decimal('amount', 10, 2); // Net Pay
            $table->decimal('deductions', 10, 2)->default(0);
            $table->decimal('bonuses', 10, 2)->default(0);
            $table->enum('status', ['generated', 'paid'])->default('generated');
            $table->date('payment_date')->nullable();
            // Using unsignedBigInteger instead of foreignId for transaction_id to ensure it's nullable and constrained correctly without assuming table order if migrations run out of sync, though strict constraint is better if possible. But here simple nullable FK is fine.
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_payments');
    }
};
