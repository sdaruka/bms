<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CompanyMember
{
    /**
     * Verify the authenticated user belongs to the company identified by
     * a route parameter named `company` or by a route-model-bound Company.
     * Super admins are always allowed.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->is_super_admin) {
            return $next($request);
        }

        $companyId = null;

        // Check route parameter 'company'
        if ($request->route('company')) {
            $companyId = $request->route('company')->getKey() ?? $request->route('company');
        }

        // Fallback to user's active company_id
        if (!$companyId) {
            $companyId = $user->company_id;
        }

        if (!$companyId || !$user->companies()->where('companies.id', $companyId)->exists()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'You do not belong to this company.'], 403);
            }
            abort(403, 'You do not belong to this company.');
        }

        return $next($request);
    }
}
