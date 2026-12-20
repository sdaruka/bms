<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\CustomerCommunication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CustomerCommunicationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the customer communications for a specific user.
     */
    public function index(User $customer)
    {
        $user = auth()->user();

        // Company scoping: the customer must belong to the same company
        if (!$user->is_super_admin && $customer->company_id !== $user->company_id) {
            return response()->json(['message' => 'Customer does not belong to your company.'], 403);
        }

        // Role check: only admin/staff can view communications; customers can view their own
        $isStaff = in_array($user->role, ['admin', 'staff'], true);
        if (!$isStaff && $customer->id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $communications = $customer->communications()->with('loggedBy')->latest()->get();
        return response()->json(['communications' => $communications]);
    }

    /**
     * Store a newly created customer communication in storage.
     */
    public function store(Request $request, User $customer)
    {
        $user = auth()->user();

        // Company scoping
        if (!$user->is_super_admin && $customer->company_id !== $user->company_id) {
            return response()->json(['message' => 'Customer does not belong to your company.'], 403);
        }

        // Only admin/staff can log communications
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'type' => ['required', 'string', Rule::in(CustomerCommunication::getTypes())],
            'subject' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $communication = $customer->communications()->create([
            'company_id' => $user->company_id,
            'type' => $request->type,
            'subject' => $request->subject,
            'content' => $request->content,
            'logged_by_user_id' => Auth::id(),
        ]);

        $communication->load('loggedBy');
        return response()->json([
            'message' => 'Communication logged successfully.',
            'communication' => $communication
        ], 201);
    }

    /**
     * Display the specified communication. (Usually not needed for logs, index is enough)
     */
    public function show(CustomerCommunication $communication)
    {
        $user = auth()->user();

        if (!$user->is_super_admin && $communication->company_id !== $user->company_id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        return response()->json(['communication' => $communication->load('loggedBy')]);
    }

    /**
     * Update the specified communication in storage.
     *
     * IMPORTANT: Add User $customer as the second argument!
     */
    public function update(Request $request, User $customer, CustomerCommunication $communication) // <-- FIXED LINE
    {
        $user = auth()->user();

        // Company scoping
        if (!$user->is_super_admin && $customer->company_id !== $user->company_id) {
            return response()->json(['message' => 'Customer does not belong to your company.'], 403);
        }

        // Ownership check: communication must belong to the customer
        if ($communication->user_id !== $customer->id) {
            return response()->json(['message' => 'Communication does not belong to this customer.'], 403);
        }

        // Only admin/staff can update
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'type' => ['required', 'string', Rule::in(CustomerCommunication::getTypes())],
            'subject' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $communication->update($request->only(['type', 'subject', 'content']));

        $communication->load('loggedBy');

        return response()->json([
            'message' => 'Communication updated successfully.',
            'communication' => $communication
        ]);
    }

    /**
     * Remove the specified communication from storage.
     *
     * IMPORTANT: Add User $customer as the second argument!
     */
    public function destroy(User $customer, CustomerCommunication $communication) // <-- FIXED LINE
    {
        $user = auth()->user();

        // Company scoping
        if (!$user->is_super_admin && $customer->company_id !== $user->company_id) {
            return response()->json(['message' => 'Customer does not belong to your company.'], 403);
        }

        // Ownership check
        if ($communication->user_id !== $customer->id) {
            return response()->json(['message' => 'Communication does not belong to this customer.'], 403);
        }

        // Only admin/staff can delete
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $communication->delete();

        return response()->json([
            'message' => 'Communication deleted successfully.'
        ]);
    }
}