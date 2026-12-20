<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Table to hold a simple account for the business.
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->timestamps();
        });

        // Table to record all transactions (payments in and out).
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts');
            $table->date('date');
            $table->enum('type', ['credit', 'debit']); // 'credit' for income, 'debit' for expenses
            $table->string('description');
            $table->decimal('amount', 10, 2);
            $table->foreignId('user_id')->nullable()->constrained('users'); // For staff/artisan payments
            $table->foreignId('customer_id')->nullable()->constrained('users'); // For customer payments
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('accounts');
    }
};
