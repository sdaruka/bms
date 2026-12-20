<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\OrderItem;
use App\Models\Rate;
use Illuminate\Http\Request; // 👈 Import Request
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\Transaction;
use App\Models\CustomerGroup; // 👈 Import CustomerGroup

class DashboardController extends Controller
{
    // 👇 Add Request $request to the method signature
    public function index(Request $request)
    {
        $role = auth()->user()->role;
        $user = auth()->user();

        // 🟢 START: New filtering logic 🟢
        $selectedGroupId = $request->input('customer_group_id');
        $customerGroups = collect([]); // Default to empty collection

        // Only admins and staff can filter by group
        if (in_array($role, ['admin', 'staff'])) {
            $customerGroups = CustomerGroup::all();
        }

        // Base query for orders
        $ordersQuery = Order::with([
            'items.product:id,name', 
            'user:id,name,phone,email,customer_group_id'
        ])->where('company_id', $user->company_id);

        // Apply role-based filtering first
        match ($role) {
            'admin', 'staff' => null, // No initial restriction
            'tailor', 'artisan' => $ordersQuery->where('assignedto', $user->id),
            'customer' => $ordersQuery->where('user_id', $user->id),
            default => $ordersQuery->whereRaw('1 = 0') // Return no results for default
        };

        // Apply customer group filter if selected
        $ordersQuery->when($selectedGroupId, function ($query) use ($selectedGroupId) {
            $query->whereHas('user', function ($subQuery) use ($selectedGroupId) {
                $subQuery->where('customer_group_id', $selectedGroupId);
            });
        });

        $orders = $ordersQuery->get();
        // 🟢 END: New filtering logic 🟢

        // 🟢 START: Add calculations for each customer group 🟢
    // This filters the orders collection for users in the 'Wholesale' group and sums their order amounts.
    $totalWholesaleAmount = $orders->filter(function ($order) {
        return $order->user && $order->user->customerGroup && strtolower($order->user->customerGroup->name) === 'wholesale';
    })->sum('total_amount');

    // Do the same for the 'Regular' group.
    $totalRegularAmount = $orders->filter(function ($order) {
        return $order->user && $order->user->customerGroup && strtolower($order->user->customerGroup->name) !== 'wholesale';
    })->sum('total_amount');
    // 🟢 END: Group calculations 🟢

        $recentOrders = $orders
            ->whereNotIn('status', ['Delivered', 'Cancelled'])
            ->filter(function ($order) {
                return Carbon::parse($order->order_date)->gte(now()->subWeek());
            });

        // Base query for transactions with eager loading
        $transactionsQuery = Transaction::with('user:id,name')->where('company_id', $user->company_id);

        // Apply role-based filtering
        if (in_array($role, ['admin', 'staff'])) {
            // No initial restriction
        } elseif (in_array($role, ['tailor', 'artisan'])) {
            $transactionsQuery->where('user_id', $user->id);
        } else { // customer
            $transactionsQuery->where('user_id', $user->id);
        }

        // Apply customer group filter to transactions if selected
        $transactionsQuery->when($selectedGroupId, function ($query) use ($selectedGroupId) {
            $query->whereHas('user', function ($subQuery) use ($selectedGroupId) {
                $subQuery->where('customer_group_id', $selectedGroupId);
            });
        });
        
        $transactions = $transactionsQuery->get();
        
        // ---- Ledger Calculations (These will now use the filtered data) ----
        $totals = [
            'billed' => 0,
            'received' => 0,
            'discount' => 0,
            'refunds' => 0,
            'design_charge' => 0,
            'final_due' => 0
        ];

        $totalOrdersAmount = $orders->sum('total_amount');

        // Credits and debits from transactions
        $totalCredits = $transactions->where('type', 'credit')->sum('amount');
        $totalDebits  = $transactions->where('type', 'debit')->sum('amount');
        $staffFinalDue = 0;
        $staffTotalReceived = $totalCredits;
        $staffTotalPayments = $totalDebits;
        if (in_array($role, ['tailor', 'artisan'])) {
            $ledgerOrders = $user->orders()->with('items')->get();
            $userTransactions = $user->transactions()->get();
            $ledgerTransactions = $userTransactions
                ->merge($user->customerTransactions()->get());

            $staffTotalReceived = $ledgerTransactions->where('type', 'credit')->sum('amount');
            $staffTotalPayments = $ledgerTransactions->where('type', 'debit')->sum('amount');
            $staffFinalDue = $ledgerOrders->sum(function ($order) {
                $billed = $order->items->sum(fn($item) => $item->rate * $item->quantity)
                    + ($order->design_charge ?? 0);
                $discount = $order->discount > 0 ? $order->discount : 0;

                return $billed - $discount;
            }) + $ledgerTransactions->where('type', 'debit')->sum('amount')
                - $ledgerTransactions->where('type', 'credit')->sum('amount');
        }

        $totals['received'] = $totalCredits;
        $totals['refunds']  = $totalDebits;

        // Final due calculation
        $totals['final_due'] = $totalOrdersAmount - $totalCredits + $totalDebits;

        // ---- Dashboard Metrics ----
        $pendingOrders = $orders->filter(fn($order) => strtolower($order->status) === 'pending')->count();
        $activeOrders = $orders->filter(fn($order) => !in_array($order->status, ['Delivered', 'Completed', 'Cancelled']))->count();
        $completedOrders = $orders->filter(fn($order) => in_array($order->status, ['Delivered', 'Completed']))->count();
        $totalOrders = $orders->count();
        $totalDues = $totalOrdersAmount - $totals['received'];

        // 👇 Pass the new variables to the view
        return view("dashboard.index", compact(
            'user',
            'orders',
            'pendingOrders',
            'recentOrders',
            'activeOrders',
            'totalOrders',
            'totals',
            'totalOrdersAmount',
            'totalCredits',
            'totalDebits',
            'staffTotalReceived',
            'staffTotalPayments',
            'staffFinalDue',
            'totalDues',
            'completedOrders',
            'customerGroups',      // Pass the groups for the filter buttons
            'selectedGroupId'    // Pass the currently selected group ID
            ,'totalWholesaleAmount' // Pass the wholesale total
            ,'totalRegularAmount'   // Pass the regular
        ));
    }
}