<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create Default Company
        $defaultCompanyId = DB::table('companies')->insertGetId([
            'name' => 'Default Company',
            'subscription_plan' => 'free',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tables = [
            'users',
            'products',
            'orders',
            'customers',
            'measurements',
            'designs',
            'customer_groups',
            'notifications',
            'accounts',
            'transactions',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    $table->foreignId('company_id')->nullable()->after('id');
                });

                // 2. Backfill Data
                DB::table($table)->update(['company_id' => $defaultCompanyId]);

                // 3. Enforce Not Null and Foreign Key
                Schema::table($table, function (Blueprint $table) {
                    $table->unsignedBigInteger('company_id')->nullable(false)->change();
                    $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'users',
            'products',
            'orders',
            'customers',
            'measurements',
            'designs',
            'customer_groups',
            'notifications',
            'accounts',
            'transactions',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropForeign(['company_id']);
                    $table->dropColumn('company_id');
                });
            }
        }
    }
};
