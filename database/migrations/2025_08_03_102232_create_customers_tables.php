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
        // This method creates the 'customers' table in the database.
        Schema::create('customers', function (Blueprint $table) {
            // A unique, auto-incrementing primary key.
            $table->id();

            // The customer's name, which cannot be null.
            $table->string('name');

            // The customer's email, which can be null and must be unique if present.
            $table->string('email')->nullable()->unique();

            // The customer's phone number, which can be null and must be unique if present.
            $table->string('phone_number')->nullable()->unique();

            // The customer's address, which can be null.
            $table->text('address')->nullable();

            // A foreign key linking the customer to the user who created them.
            // It references the 'id' column on the 'users' table.
            // If the user is deleted, the user_id will be set to null (CASCADE).
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');

            // The standard Laravel timestamp columns: 'created_at' and 'updated_at'.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This method deletes the 'customers' table if the migration is rolled back.
        Schema::dropIfExists('customers');
    }
};
