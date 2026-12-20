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
        Schema::table('companies', function (Blueprint $table) {
            $table->time('attendance_check_in')->default('09:00')->after('website');
            $table->time('attendance_check_out')->default('18:00')->after('attendance_check_in');
            $table->string('weekends')->default('Sunday')->after('attendance_check_out'); // Store as comma-separated or JSON
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['attendance_check_in', 'attendance_check_out', 'weekends']);
        });
    }
};
