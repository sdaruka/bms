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

        DB::table('staff_salaries')
            ->orderBy('id')
            ->chunkById(500, function ($salaries) use ($fallbackCompanyId) {
                foreach ($salaries as $salary) {
                    $companyId = DB::table('companies')
                        ->where('id', $salary->company_id)
                        ->value('id');

                    if (!$companyId) {
                        $userCompanyId = DB::table('users')
                            ->where('id', $salary->user_id)
                            ->value('company_id');
                        $companyId = DB::table('companies')
                            ->where('id', $userCompanyId)
                            ->value('id') ?? $fallbackCompanyId;

                        DB::table('staff_salaries')
                            ->where('id', $salary->id)
                            ->update(['company_id' => $companyId]);
                    }
                }
            });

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
