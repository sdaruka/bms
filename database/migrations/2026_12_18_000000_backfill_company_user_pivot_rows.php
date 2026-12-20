<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Backfill missing company_user pivot rows.
     *
     * Some users have users.company_id set but no matching row in the
     * company_user pivot table, which makes the CompanyActive middleware
     * log them out with "No active company is assigned to your account."
     * This inserts the missing pivot row for each affected user.
     *
     * Idempotent: only inserts rows that do not already exist for the
     * user's current (user_id, company_id) pair.
     */
    public function up(): void
    {
        $validRoles = ['admin', 'staff', 'customer', 'tailor', 'artisan'];

        $users = DB::table('users')
            ->whereNotNull('company_id')
            ->whereExists(fn ($q) => $q
                ->select(DB::raw(1))
                ->from('companies')
                ->whereColumn('companies.id', 'users.company_id'))
            ->whereNotExists(fn ($q) => $q
                ->select(DB::raw(1))
                ->from('company_user')
                ->whereColumn('company_user.user_id', 'users.id')
                ->whereColumn('company_user.company_id', 'users.company_id'))
            ->get(['id', 'company_id', 'role']);

        $now = now();
        $rows = [];

        foreach ($users as $user) {
            $rows[] = [
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'role' => in_array($user->role, $validRoles, true) ? $user->role : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('company_user')->insert($chunk);
        }
    }

    public function down(): void
    {
        // Data backfill — intentionally not reversed.
    }
};