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
        if (!Schema::hasColumn('staff_salaries', 'company_id')) {
            Schema::table('staff_salaries', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('user_id');
            });
        }

        // Repair rows created before staff salaries were company-scoped. Prefer
        // the salary user's company; fall back to the first active company.
        $fallbackCompanyId = DB::table('companies')->where('is_active', true)->value('id')
            ?? DB::table('companies')->value('id');

        DB::statement(
            'UPDATE staff_salaries ss
             LEFT JOIN users u ON u.id = ss.user_id
             LEFT JOIN companies c ON c.id = ss.company_id
             LEFT JOIN companies uc ON uc.id = u.company_id
             SET ss.company_id = COALESCE(uc.id, ?)
             WHERE c.id IS NULL',
            [$fallbackCompanyId]
        );

        Schema::table('staff_salaries', function (Blueprint $table) {
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_salaries', function (Blueprint $table) {
            if (Schema::hasColumn('staff_salaries', 'company_id')) {
                $table->dropForeign(['company_id']);
                $table->dropIndex(['company_id']);
                $table->dropColumn('company_id');
            }
        });
    }
};
