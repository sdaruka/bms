<?php

namespace App\Policies;

use App\Models\AiModelTest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AiModelTestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $loggedInUser, AiModelTest $model): Response
    {
        // Super admins can view any test
        if ($loggedInUser->is_super_admin) {
            return Response::allow();
        }

        // Admins and staff can view any test in their company
        if ($loggedInUser->role === 'admin' || $loggedInUser->role === 'staff') {
            return $loggedInUser->company_id === $model->company_id
                ? Response::allow()
                : Response::deny('You do not have permission to view this test.');
        }

        // Other users can only view their own tests
        return $loggedInUser->id === $model->user_id
            ? Response::allow()
            : Response::deny('You do not have permission to view this test.');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): Response
    {
        return Response::allow();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $loggedInUser, AiModelTest $model): Response
    {
        // Super admins can update any test
        if ($loggedInUser->is_super_admin) {
            return Response::allow();
        }

        if ($loggedInUser->role === 'admin' || $loggedInUser->role === 'staff') {
            return $loggedInUser->company_id === $model->company_id
                ? Response::allow()
                : Response::deny('You do not have permission to update this test.');
        }

        return $loggedInUser->id === $model->user_id
            ? Response::allow()
            : Response::deny('You do not have permission to update this test.');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $loggedInUser, AiModelTest $model): Response
    {
        // Super admins can delete any test
        if ($loggedInUser->is_super_admin) {
            return Response::allow();
        }

        if ($loggedInUser->role === 'admin' || $loggedInUser->is_super_admin) {
            return $loggedInUser->company_id === $model->company_id
                ? Response::allow()
                : Response::deny('You do not have permission to delete this test.');
        }

        return $loggedInUser->id === $model->user_id
            ? Response::allow()
            : Response::deny('You do not have permission to delete this test.');
    }
}
