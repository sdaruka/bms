<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->enum('status', [
                'present', 'absent', 'half_day', 'leave', 'week_off', 'holiday',
            ])->default('present')->change();
        });
    }

    public function down(): void
    {
        DB::table('attendances')
            ->whereIn('status', ['week_off', 'holiday'])
            ->update(['status' => 'leave']);

        Schema::table('attendances', function (Blueprint $table) {
            $table->enum('status', [
                'present', 'absent', 'half_day', 'leave',
            ])->default('present')->change();
        });
    }
};
