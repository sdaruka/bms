<?php

namespace App\Policies;

use App\Models\AiMeasurementAnalysis;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AiMeasurementAnalysisPolicy
{
    /**
     * Determine whether the user can view any analyses.
     */
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    /**
     * Determine whether the user can view the analysis.
     */
    public function view(User $user, AiMeasurementAnalysis $analysis): Response
    {
        if ($user->is_super_admin) {
            return Response::allow();
        }

        if ($user->role === 'admin' || $user->role === 'staff') {
            return $user->company_id === $analysis->company_id
                ? Response::allow()
                : Response::deny('You do not belong to this analysis\'s company.');
        }

        return $user->id === $analysis->user_id
            ? Response::allow()
            : Response::deny('You can only view your own analyses.');
    }

    /**
     * Determine whether the user can create analyses.
     */
    public function create(User $user): Response
    {
        if ($user->is_super_admin) {
            return Response::allow();
        }

        return in_array($user->role, ['admin', 'staff', 'customer'], true)
            ? Response::allow()
            : Response::deny('Only admin, staff, and customers can create analyses.');
    }

    /**
     * Determine whether the user can update the analysis.
     */
    public function update(User $user, AiMeasurementAnalysis $analysis): Response
    {
        if ($user->is_super_admin) {
            return Response::allow();
        }

        if ($user->role === 'admin' || $user->role === 'staff') {
            return $user->company_id === $analysis->company_id
                ? Response::allow()
                : Response::deny('You do not belong to this analysis\'s company.');
        }

        return $user->id === $analysis->user_id
            ? Response::allow()
            : Response::deny('You can only update your own analyses.');
    }

    /**
     * Determine whether the user can delete the analysis.
     */
    public function delete(User $user, AiMeasurementAnalysis $analysis): Response
    {
        if ($user->is_super_admin) {
            return Response::allow();
        }

        if ($user->role === 'admin' || $user->role === 'staff') {
            return $user->company_id === $analysis->company_id
                ? Response::allow()
                : Response::deny('You do not belong to this analysis\'s company.');
        }

        return $user->id === $analysis->user_id
            ? Response::allow()
            : Response::deny('You can only delete your own analyses.');
    }

    /**
     * Determine whether the user can approve the analysis.
     */
    public function approve(User $user, AiMeasurementAnalysis $analysis): Response
    {
        if ($user->is_super_admin) {
            return Response::allow();
        }

        return in_array($user->role, ['admin', 'staff'], true) && $user->company_id === $analysis->company_id
            ? Response::allow()
            : Response::deny('Only admin or staff can approve analyses.');
    }
}
