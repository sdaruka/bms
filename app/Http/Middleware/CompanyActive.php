<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class CompanyActive
{
    /**
     * Ensure the authenticated user has an active company context.
     *
     * Fallback policy (never fall back to company_id = 1):
     * - Super admin with no company_id -> redirect to super-admin companies list
     *   (super-admin routes are outside this middleware, so this is a safety net)
     * - Regular user with exactly 1 active company -> auto-assign it
     * - Regular user with multiple active companies -> redirect to company picker
     * - Regular user with 0 active companies -> log out with error
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return redirect('/login');
        }

        // Super admins can operate without an active company context.
        // They can specify company_id in the request for company-scoped actions.
        if ($user->is_super_admin) {
            return $next($request);
        }

        $companyId = $user->company_id;

        // Validate that the company exists and is active
        if ($companyId) {
            $company = $user->companies()->where('companies.id', $companyId)->where('companies.is_active', true)->first();
            if ($company) {
                return $next($request);
            }

            // Company is missing, inactive, or user no longer belongs to it
            // Re-evaluate available active companies
        }

        $activeCompanies = $user->companies()
            ->where('companies.is_active', true)
            ->get();

        $count = $activeCompanies->count();

        if ($count === 1) {
            // Auto-assign the single active company and sync role from pivot
            $company = $activeCompanies->first();
            $pivotRole = $company->pivot->role ?? null;
            $updateData = ['company_id' => $company->id];
            if ($pivotRole && in_array($pivotRole, ['admin', 'staff', 'customer', 'tailor', 'artisan'])) {
                $updateData['role'] = $pivotRole;
            }
            $user->update($updateData);

            return $next($request);
        }

        if ($count > 1) {
            return Redirect::route('company.picker')
                ->with('info', 'Please select a company to continue.');
        }

        // 0 active companies: log out
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('login.view')
            ->with('error', 'No active company is assigned to your account. Please contact support.');
    }
}
