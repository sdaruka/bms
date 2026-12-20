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
        Schema::table('transactions', function (Blueprint $table) {
            // Drop the old foreign key that incorrectly pointed to 'users'
            $table->dropForeign(['customer_id']);

            // Add correct foreign key pointing to 'customers' table
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Revert: drop the corrected foreign key
            $table->dropForeign(['customer_id']);

            // Restore the original foreign key pointing to 'users'
            $table->foreign('customer_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
