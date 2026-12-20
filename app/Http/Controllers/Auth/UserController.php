<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage; // Import the Storage facade
use Illuminate\Validation\Rule;
use App\Http\Requests\StoreUserRequest; // Import the new Form Request
use App\Http\Requests\UpdateUserRequest; // Import the new Form Request
use Illuminate\Support\Facades\File; // Import File facade
use Illuminate\Support\Facades\Log; // Import Log facade
use App\Models\CustomerGroup; // Import CustomerGroup model
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Support\Collection;
// use Illuminate\Support\Facades\Validator;
// use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
class UserController extends Controller
{
    /**
     * Apply authorization middleware.
     * Note: You can apply these in web.php routes as well or use more granular policies.
     */
    public function __construct()
    {
        $this->middleware('check.auth'); // Ensure user is authenticated for all user actions
        // Policies will handle the specific authorizations within methods
    }

    /**
     * Display a listing of the users.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Authorize that only admins or staff can view the user list
        // Customers should not see this list.
        $this->authorize('viewAny', User::class);

        $search = $request->input('search');
        $role = $request->input('role'); // Filter by role, e.g., 'customer', 'staff', 'admin'
        $status = $request->input('status'); // Filter by active status

        $query = User::query();

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Apply role filter
        if ($role && $role !== 'all') { // Assuming 'all' means no role filter
            $query->where('role', $role);
        }

        // Apply status filter
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status === 'deleted') { // For soft deleted users
            $query->onlyTrashed();
        }

        // Ensure staff cannot see admins, and customers only see themselves (handled by policy for showProfile)
        $viewer = auth()->user();
        if ($viewer->role === 'staff') {
            $query->where('role', '!=', 'admin');
        }

        // For performance, ensure 'name', 'email', 'phone', 'address' columns are indexed in your 'users' table.
        $users = $query->latest()->paginate(10); // Paginate the results

        return view('users.index', compact('users', 'search', 'role', 'status'));
    }

    /**
     * Show the form for creating a new user.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $this->authorize('create', User::class); // Only admin/staff can create users
        $customerGroups = CustomerGroup::all(); 
        $companies = auth()->user()->is_super_admin ? \App\Models\Company::all() : collect();
        return view('users.create', compact('customerGroups', 'companies'));
    }

    /**
     * Store a newly created user in storage.
     *
     * @param  \App\Http\Requests\StoreUserRequest  $request
     * @param  \App\Services\SubscriptionService  $subscriptionService
     * @return \Illuminate\Http\RedirectResponse
     */
   public function store(StoreUserRequest $request, \App\Services\SubscriptionService $subscriptionService)
{
    $this->authorize('create', User::class);

    // Check user limit
    if (!$subscriptionService->canAddUser(auth()->user()->company)) {
        return redirect()->back()->with('error', 'User limit reached for your current plan. Please upgrade to add more users.')->withInput();
    }

    $validatedData = $request->validated();
    $profilePicturePath = null;

    if ($request->hasFile('profile_picture')) {
        $image = $request->file('profile_picture');
        $filename = time() . '.' . $image->getClientOriginalExtension();
        $destinationPath = btms_public_path('images/profile_picture');

        if (!File::isDirectory($destinationPath)) {
            File::makeDirectory($destinationPath, 0777, true, true);
        }

        $image->move($destinationPath, $filename);
        $profilePicturePath = 'images/profile_picture/' . $filename;
    }

    $validatedData['profile_picture'] = $profilePicturePath;

    $validatedData['password'] = isset($validatedData['password'])
        ? $validatedData['password']
        : config('auth.default_user_password', 'password');

    // Handle is_super_admin (only if provided and allowed by request validation)
    if ($request->has('is_super_admin')) {
        $validatedData['is_super_admin'] = $request->boolean('is_super_admin');
    }

    $user = User::create($validatedData);

    // Sync companies if provided (Super Admin only)
    if ($request->has('companies')) {
        $user->companies()->sync($request->input('companies'));
    } else {
        // Default to the current company if not specified
        $user->companies()->sync([auth()->user()->company_id]);
    }

    Customer::create([
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'phone_number' => $user->phone,
    ]);

    return redirect()->route('users.index')->with('success', 'User created successfully!');
}

    /**
     * Store a newly created customer in storage (API endpoint).
     * This is typically for frontend forms that create customers quickly.
     *
     * @param  \App\Http\Requests\StoreUserRequest  $request
     * @param  \App\Services\SubscriptionService  $subscriptionService
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeCustomer(StoreUserRequest $request, \App\Services\SubscriptionService $subscriptionService)
{
    // Authorize customer creation via policy
    $this->authorize('createCustomer', auth()->user());

    // Check user limit
    if (!$subscriptionService->canAddUser(auth()->user()->company)) {
        return response()->json([
            'success' => false,
            'message' => 'User limit reached for your current plan. Please upgrade to add more users.'
        ], 403);
    }
    $validatedData = $request->validated();

    $validatedData['role'] = 'customer';
    $validatedData['is_active'] = true;
    $validatedData['password'] = config('auth.default_customer_password', '123456');
    // $validatedData['customer_group_id'] = null;

    DB::transaction(function () use (&$user, $validatedData) {
    $user = User::create($validatedData);
        
    Customer::create([
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'phone_number' => $user->phone,
        'customer_group_id' => $validatedData['customer_group_id'],
    ]);
});


    return response()->json([
        'success' => true,
        'message' => 'Customer created successfully!',
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
        ]
    ]);
}

    /**
     * Display the specified user's profile.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\View\View
     */
    public function showProfile(User $user)
    {
        // Authorize that the current user can view this specific profile
        $this->authorize('view', $user);

        return view('profile.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\View\View
     */
    public function edit(User $user)
    {
        // Authorize that the current user can update this specific user
        $this->authorize('update', $user);
        $customerGroups = CustomerGroup::all(); // Get all groups
        $companies = auth()->user()->is_super_admin ? \App\Models\Company::all() : collect();
        return view('profile.edit', compact('user', 'customerGroups', 'companies'));
    }

    /**
     * Update the specified user in storage.
     *
     * @param  \App\Http\Requests\UpdateUserRequest  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
public function update(UpdateUserRequest $request, User $user)
{
    $this->authorize('update', $user);

    \Log::info('[UserController] Starting user update process', [
        'user_id' => $user->id,
        'updating_user_id' => auth()->id()
    ]);

    $validatedData = $request->validated();

    // --- Handle profile picture upload/removal ---
    $profilePicturePath = $user->profile_picture;

    if ($request->hasFile('profile_picture')) {
        $image = $request->file('profile_picture');
        $filename = time() . '.' . $image->getClientOriginalExtension();
        $destinationPath = btms_public_path('images/profile_picture');

        // Delete old profile picture if it exists
        if ($user->profile_picture && File::exists(btms_public_path($user->profile_picture))) {
            File::delete(btms_public_path($user->profile_picture));
        }

        // Ensure the directory exists
        if (!File::isDirectory($destinationPath)) {
            File::makeDirectory($destinationPath, 0777, true, true);
        }

        // Move the new uploaded file
        $image->move($destinationPath, $filename);

        // Set the new relative path
        $profilePicturePath = 'images/profile_picture/' . $filename;

    } elseif ($request->boolean('profile_picture_removed')) {
        if ($user->profile_picture && File::exists(btms_public_path($user->profile_picture))) {
            File::delete(btms_public_path($user->profile_picture));
        }
        $profilePicturePath = null;
    }

    $validatedData['profile_picture'] = $profilePicturePath;
    // --- End profile picture handling ---

    // Only update password if provided
    if (!empty($validatedData['password'])) {
        $validatedData['password'] = $validatedData['password'];
    } else {
        unset($validatedData['password']);
    }

    // Prevent non-admins from changing roles or activity status of others.
    // Even when updating their own profile, non-admins cannot change role/is_active.
    if (auth()->user()->role !== 'admin') {
        unset($validatedData['role'], $validatedData['is_active'], $validatedData['is_super_admin'], $validatedData['companies']);
    }

    // Handle is_super_admin (only if provided and allowed by request validation)
    if ($request->has('is_super_admin')) {
        $validatedData['is_super_admin'] = $request->boolean('is_super_admin');
    }

    $user->update($validatedData);

    // Sync companies if provided (Super Admin only)
    if ($request->has('companies')) {
        $user->companies()->sync($request->input('companies'));
    }

    if ($user->customer) {
        $user->customer->update([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'phone' => $validatedData['phone'],
        ]);
    }

    \Log::info('[UserController] User updated successfully', ['user_id' => $user->id]);

    return redirect()->route('users.index')->with('success', 'User updated successfully!');
}

    /**
     * Remove the specified user from storage (soft delete).
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(User $user)
    {
        // Authorize that the current user can delete this specific user
        $this->authorize('delete', $user);

        // Prevent a user from deleting themselves
        if (auth()->id() === $user->id) {
            return back()->with('error', 'You cannot delete your own account!');
        }

        // Optionally delete profile picture from storage
        if ($user->profile_picture) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $user->profile_picture));
        }

        $user->delete(); // This performs a soft delete due to SoftDeletes trait

        return redirect()->route('users.index')->with('success', 'User deleted successfully!');
    }

    /**
     * Restore a soft-deleted user.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function restore($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $user); // Authorize restore permission

        $user->restore();

        return redirect()->route('users.index')->with('success', 'User restored successfully!');
    }

    /**
     * Permanently delete a user (force delete).
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function forceDelete($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $user); // Authorize force delete permission

        // Permanently delete profile picture from storage
        if ($user->profile_picture) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $user->profile_picture));
        }

        $user->forceDelete(); // This permanently deletes the user

        return redirect()->route('users.index')->with('success', 'User permanently deleted!');
    }
    /**
     * Get the FCM token for the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
     public function updateFcmToken(Request $request)
    {
        try {
            // 1. Validate the incoming request data
            $request->validate([
                'fcm_token' => 'required|string|max:255', // Expecting 'fcm_token'
            ]);

            // 2. Ensure a user is authenticated (middleware should handle this, but good defensive check)
            if ($request->user()) {
                // 3. Update the authenticated user's fcm_token
                $request->user()->update(['fcm_token' => $request->fcm_token]); // Use $request->fcm_token here
                return response()->json(['success' => true, 'message' => 'FCM token updated successfully.']);
            } else {
                // This should ideally not be reached if middleware is working, but provides a clear response
                return response()->json(['success' => false, 'message' => 'User not authenticated.'], 401);
            }

        } catch (ValidationException $e) {
            // Catch validation errors specifically
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            // Catch other general exceptions
            report($e); // Log the exception to Laravel logs
            return response()->json(['success' => false, 'message' => 'An internal server error occurred.'], 500);
        }
    }
    // public function showLedger(User $user)
    // {
    //     // Eager-load orders and their nested orderItems.
    //     // 🟢 MODIFICATION: Eager-load the 'product' relationship from 'orderItems'
    //     // This is crucial to get the product name from the 'products' table.
    //     $orders = $user->orders()->with('items.product')->orderBy('created_at', 'asc')->get();

    //     $runningDue = 0;
    //     $totalBilled = 0;
    //     $totalReceived = 0;
    //     $totalDiscount = 0;
    //     $totalDesignCharge = 0;

    //     foreach ($orders as $order) {
    //         // Calculate the billed amount by summing the rate from all order_items
    //         $billedAmount = $order->items->sum('rate');
            
    //         // Calculate the running due for each order
    //         $orderDue = ($billedAmount ?? 0) - ($order->amount_received ?? 0) - ($order->discount ?? 0) + ($order->design_charge ?? 0);
    //         $runningDue += $orderDue;

    //         // Add new attributes to the order object for easier access in the view
    //         $order->billed_amount = $billedAmount; 
    //         $order->due_till_date = $runningDue; 

    //         // Accumulate totals for the summary
    //         $totalBilled += $billedAmount ?? 0;
    //         $totalReceived += $order->amount_received ?? 0;

    //         $totalDiscount += $order->discount ?? 0;
    //         $totalDesignCharge += $order->design_charge ?? 0;
    //     }

    //     $finalDue = $totalBilled - $totalReceived - $totalDiscount + $totalDesignCharge;

    //     // Prepare summary data
    //     $totals = [
    //         'billed' => $totalBilled,
    //         'received' => $totalReceived,
    //         'discount' => $totalDiscount,
    //         'design_charge' => $totalDesignCharge,
    //         'final_due' => $finalDue
    //     ];

    //     return view('users.ledger', compact('user', 'orders', 'totals'));
    // }
public function showLedger(Request $request, User $user)
{
    // Authorization: self, admin, or staff of the same company can view ledger
    $viewer = auth()->user();
    if ($viewer->id !== $user->id && !in_array($viewer->role, ['admin', 'staff'], true)) {
        abort(403, 'Unauthorized access to this ledger.');
    }
    if ($viewer->role !== 'super_admin' && $viewer->company_id !== $user->company_id) {
        abort(403, 'You can only view ledgers for users in your company.');
    }

    $startDate = $request->filled('start_date') ? $request->start_date : null;
    $endDate   = $request->filled('end_date')   ? $request->end_date   : null;
    $typeFilter = ($request->filled('type') && $request->type !== 'all') ? $request->type : null;

    // ── Helper: compute net balance (runningDue) for a set of events ─────────
    $computeBalance = function (\Illuminate\Support\Collection $events) use (&$computeBalance): float {
        $balance = 0.0;
        foreach ($events as $e) {
            switch ($e->type) {
                case 'order_billed':    $balance += $e->debit;  break;
                case 'order_discount':  $balance -= $e->credit; break;
                case 'payment_received':$balance -= $e->credit; break;
                case 'refund_issued':   $balance += $e->debit;  break;
                case 'staff_advance':   $balance += $e->debit;  break;
                case 'staff_repayment': $balance -= $e->credit; break;
            }
        }
        return $balance;
    };

    // ── Helper: build ledger events from orders + transactions ────────────────
    $buildEvents = function ($orders, $transactions): \Illuminate\Support\Collection {
        $events = collect([]);
        foreach ($orders as $order) {
            $itemsTotal  = $order->items->sum(fn($i) => $i->rate * $i->quantity);
            $grossAmount = $itemsTotal + ($order->design_charge ?? 0);
            $itemNames   = $order->items->map(fn($i) => optional($i->product)->name)->filter()->implode(', ');
            $events->push((object) [
                'type'         => 'order_billed',
                'description'  => 'Order #' . $order->id . ' Billed' . ($itemNames ? ' for: ' . $itemNames : ''),
                'amount'       => $grossAmount,
                'credit'       => 0,
                'debit'        => $grossAmount,
                'date'         => $order->created_at,
                'related_id'   => $order->id,
                'related_type' => 'order',
            ]);
            if ($order->discount > 0) {
                $events->push((object) [
                    'type'         => 'order_discount',
                    'description'  => 'Discount for Order #' . $order->id,
                    'amount'       => $order->discount,
                    'credit'       => $order->discount,
                    'debit'        => 0,
                    'date'         => $order->updated_at,
                    'related_id'   => $order->id,
                    'related_type' => 'order',
                ]);
            }
        }
        foreach ($transactions as $transaction) {
            $isStaff     = !is_null($transaction->user_id) && is_null($transaction->customer_id);
            $creditAmount = 0;
            $debitAmount  = 0;
            if ($isStaff) {
                if ($transaction->type === 'debit') { $eventType = 'staff_advance';    $debitAmount  = $transaction->amount; }
                else                               { $eventType = 'staff_repayment';  $creditAmount = $transaction->amount; }
            } else {
                if ($transaction->type === 'debit') { $eventType = 'refund_issued';    $debitAmount  = $transaction->amount; }
                else                               { $eventType = 'payment_received'; $creditAmount = $transaction->amount; }
            }
            $events->push((object) [
                'type'         => $eventType,
                'description'  => $transaction->description ?? 'N/A',
                'amount'       => $transaction->amount,
                'credit'       => $creditAmount,
                'debit'        => $debitAmount,
                'date'         => $transaction->date ?? $transaction->created_at,
                'related_id'   => $transaction->id,
                'related_type' => 'transaction',
            ]);
        }
        return $events;
    };

    // ── 1. Calculate Balance B/F (all entries BEFORE start_date) ─────────────
    $balanceBF = 0.0;
    if ($startDate) {
        $bfOrders = $user->orders()->with('items.product')
            ->whereDate('created_at', '<', $startDate)->get();
        $bfStaffTx = $user->transactions()->whereDate('date', '<', $startDate)->get();
        $bfCustTx  = $user->customerTransactions()
            ? $user->customerTransactions()->whereDate('date', '<', $startDate)->get()
            : collect([]);
        $bfEvents  = $buildEvents($bfOrders, $bfStaffTx->merge($bfCustTx));
        $balanceBF = $computeBalance($bfEvents);
    }

    // ── 2. Fetch current-period data (with date + type filters) ───────────────
    $ordersQuery = $user->orders()->with('items.product');
    if ($startDate) $ordersQuery->whereDate('created_at', '>=', $startDate);
    if ($endDate)   $ordersQuery->whereDate('created_at', '<=', $endDate);
    $orders = $ordersQuery->get() ?? collect([]);

    $staffTxQuery = $user->transactions();
    $custTxQuery  = $user->customerTransactions();
    if ($startDate) { $staffTxQuery->whereDate('date', '>=', $startDate); if ($custTxQuery) $custTxQuery->whereDate('date', '>=', $startDate); }
    if ($endDate)   { $staffTxQuery->whereDate('date', '<=', $endDate);   if ($custTxQuery) $custTxQuery->whereDate('date', '<=', $endDate); }
    if ($typeFilter) { $staffTxQuery->where('type', $typeFilter); if ($custTxQuery) $custTxQuery->where('type', $typeFilter); }
    $allTransactions = $staffTxQuery->get()->merge($custTxQuery ? $custTxQuery->get() : collect([]));

    // ── 3. Build period ledger events ─────────────────────────────────────────
    $ledgerEvents = collect([]);
    if (!$typeFilter || $typeFilter === 'debit') {
        $ledgerEvents = $buildEvents($orders, collect([]));
    }
    foreach ($allTransactions as $tx) {
        $isStaff = !is_null($tx->user_id) && is_null($tx->customer_id);
        $credit = $debit = 0;
        if ($isStaff) {
            if ($tx->type === 'debit') { $et = 'staff_advance';    $debit  = $tx->amount; }
            else                      { $et = 'staff_repayment';  $credit = $tx->amount; }
        } else {
            if ($tx->type === 'debit') { $et = 'refund_issued';    $debit  = $tx->amount; }
            else                      { $et = 'payment_received'; $credit = $tx->amount; }
        }
        $ledgerEvents->push((object) [
            'type' => $et, 'description' => $tx->description ?? 'N/A',
            'amount' => $tx->amount, 'credit' => $credit, 'debit' => $debit,
            'date' => $tx->date ?? $tx->created_at,
            'related_id' => $tx->id, 'related_type' => 'transaction',
        ]);
    }

    // ── 4. Sort by date ───────────────────────────────────────────────────────
    $sortedLedger = $ledgerEvents->sortBy('date')->values();

    // ── 5. Prepend Balance B/F row (only when date filter is applied) ─────────
    if ($startDate) {
        $bfRow = (object) [
            'type'         => 'balance_bf',
            'description'  => 'Balance B/F',
            'amount'       => abs($balanceBF),
            'credit'       => $balanceBF < 0 ? abs($balanceBF) : 0,
            'debit'        => $balanceBF >= 0 ? abs($balanceBF) : 0,
            'date'         => $startDate,
            'related_id'   => null,
            'related_type' => 'bf',
            'due_till_date'=> $balanceBF,
        ];
        $sortedLedger->prepend($bfRow);
    }

    // ── 6. Calculate running balance and period totals ────────────────────────
    $runningDue = $balanceBF;
    $totals = ['billed'=>0,'quantity'=>0,'received'=>0,'discount'=>0,
                'refunds'=>0,'staff_advances'=>0,'staff_repayments'=>0,
                'design_charge'=>0,'final_due'=>0,'balance_bf'=>$balanceBF];

    foreach ($sortedLedger as $event) {
        if ($event->type === 'balance_bf') { $event->due_till_date = $balanceBF; continue; }
        switch ($event->type) {
            case 'order_billed':
                $runningDue += $event->debit;
                $totals['billed'] += $event->debit;
                $order = $orders->firstWhere('id', $event->related_id);
                if ($order) { $totals['quantity'] += $order->items->sum('quantity'); $totals['design_charge'] += $order->design_charge ?? 0; }
                break;
            case 'order_discount':   $runningDue -= $event->credit; $totals['discount']          += $event->credit; break;
            case 'payment_received': $runningDue -= $event->credit; $totals['received']          += $event->credit; break;
            case 'refund_issued':    $runningDue += $event->debit;  $totals['refunds']           += $event->debit;  break;
            case 'staff_advance':    $runningDue += $event->debit;  $totals['staff_advances']    += $event->debit;  break;
            case 'staff_repayment':  $runningDue -= $event->credit; $totals['staff_repayments']  += $event->credit; break;
        }
        $event->due_till_date = $runningDue;
    }
    $totals['final_due'] = $runningDue;

    // ── 7. Return view ────────────────────────────────────────────────────────
    return view('users.ledger', compact('user', 'sortedLedger', 'totals'));
}
/**
     * Show the print-friendly ledger for a user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\View\View
     */
    public function printLedger(User $user)
    {
        // Authorization: self, admin, or staff of the same company can view ledger
        $viewer = auth()->user();
        if ($viewer->id !== $user->id && !in_array($viewer->role, ['admin', 'staff'], true)) {
            abort(403, 'Unauthorized access to this ledger.');
        }
        if ($viewer->role !== 'super_admin' && $viewer->company_id !== $user->company_id) {
            abort(403, 'You can only view ledgers for users in your company.');
        }

        // 1. Fetch all orders for the user (only applies if the user is a customer).
        $orders = $user->orders()->with('items.product')->get() ?? collect([]);

        // 2. Fetch all transactions related to this user (both staff and customer).
        $staffTransactions = $user->transactions()->get() ?? collect([]);
        $customerTransactions = $user->customerTransactions()->get() ?? collect([]);
        $allTransactions = $staffTransactions->merge($customerTransactions);
        
        // Ledger collection
        $ledgerEvents = collect([]);

        // 3. Process Orders
        foreach ($orders as $order) {
            // 🔹 Correct billed amount formula (Gross)
            $itemsTotal = $order->items->sum(function ($item) {
                return ($item->rate * $item->quantity);
            });
            $designCharge = $order->design_charge ?? 0;
            $grossAmount = $itemsTotal + $designCharge;

            $itemNames = $order->items->map(fn($item) => optional($item->product)->name)->filter()->implode(', ');
            $description = "Order #" . $order->id . " Billed" . ($itemNames ? " for: " . $itemNames : "");

            // 1. Gross Billed Entry (Debit)
            $ledgerEvents->push((object) [
                'type' => 'order_billed',
                'description' => $description,
                'amount' => $grossAmount,
                'credit' => 0,
                'debit' => $grossAmount,
                'date' => $order->created_at,
                'related_id' => $order->id,
                'related_type' => 'order',
            ]);

            // 2. Discount Entry (Credit) - if any
            if ($order->discount > 0) {
                $ledgerEvents->push((object) [
                    'type' => 'order_discount',
                    'description' => "Discount for Order #" . $order->id,
                    'amount' => $order->discount,
                    'credit' => $order->discount,
                    'debit' => 0,
                    'date' => $order->updated_at,
                    'related_id' => $order->id,
                    'related_type' => 'order',
                ]);
            }
        }

        // 4. Process Transactions
        foreach ($allTransactions as $transaction) {
            $isStaffTransaction = !is_null($transaction->user_id) && is_null($transaction->customer_id);
            
            $eventType = '';
            $description = $transaction->description ?? 'N/A';
            $creditAmount = 0;
            $debitAmount = 0;

            if ($isStaffTransaction) {
                if ($transaction->type === 'debit') {
                    $eventType = 'staff_advance';
                    $debitAmount = $transaction->amount;
                } else {
                    $eventType = 'staff_repayment';
                    $creditAmount = $transaction->amount;
                }
            } else {
                if ($transaction->type === 'debit') {
                    $eventType = 'refund_issued';
                    $debitAmount = $transaction->amount;
                } else {
                    $eventType = 'payment_received';
                    $creditAmount = $transaction->amount;
                }
            }
            
            $ledgerEvents->push((object) [
                'type' => $eventType,
                'description' => $description,
                'amount' => $transaction->amount,
                'credit' => $creditAmount,
                'debit' => $debitAmount,
                'date' => $transaction->date ?? $transaction->created_at,
                'related_id' => $transaction->id,
                'related_type' => 'transaction',
            ]);
        }
        
        // 5. Sort by date
        $sortedLedger = $ledgerEvents->sortBy('date');

        // 6. Calculate running balance and totals
        $runningDue = 0;
        $totals = [
            'billed' => 0,
            'quantity' => 0,
            'received' => 0,
            'discount' => 0,
            'refunds' => 0,
            'staff_advances' => 0,
            'staff_repayments' => 0,
            'design_charge' => 0,
            'final_due' => 0
        ];

        foreach ($sortedLedger as $event) {
            switch ($event->type) {
                case 'order_billed':
                    $runningDue += $event->debit;
                    $totals['billed'] += $event->debit;

                    $order = $orders->firstWhere('id', $event->related_id);
                    if ($order) {
                        // Add quantities & design charge separately for reporting
                        $totals['quantity'] += $order->items->sum('quantity');
                        $totals['design_charge'] += $order->design_charge ?? 0;
                    }
                    break;
                case 'order_discount':
                    $runningDue -= $event->credit;
                    $totals['discount'] += $event->credit;
                    break;
                case 'payment_received':
                    $runningDue -= $event->credit;
                    $totals['received'] += $event->credit;
                    break;
                case 'refund_issued':
                    $runningDue += $event->debit;
                    $totals['refunds'] += $event->debit;
                    break;
                case 'staff_advance':
                    $runningDue += $event->debit;
                    $totals['staff_advances'] += $event->debit;
                    break;
                case 'staff_repayment':
                    $runningDue -= $event->credit;
                    $totals['staff_repayments'] += $event->credit;
                    break;
            }
            $event->due_till_date = $runningDue;
        }
        
        $totals['final_due'] = $runningDue;

        // 7. Return the NEW print view
        return view('users.ledger-print', compact('user', 'sortedLedger', 'totals'));
    }

}