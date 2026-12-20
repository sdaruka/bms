<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{User, Product, Order, CustomerGroup, Measurement, Account};
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function syncAll()
    {
        $user = auth()->user();
        $companyId = $user->company_id;

        // Fetch all critical data for the company
        $customers = User::where('company_id', $companyId)
            ->where('role', 'customer')
            ->orderBy('name')
            ->get();

        $products = Product::where('company_id', $companyId)
            ->with(['designs', 'measurements', 'rates'])
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'designs' => $p->designs->map(fn($d) => [
                        'id' => $d->id,
                        'design_title' => trim($d->design_title),
                        'image_url' => asset($d->design_image),
                    ]),
                    'measurements' => $p->measurements->map(fn($m) => [
                        'id' => $m->id,
                        'name' => $m->name,
                    ]),
                    'current_rate' => optional($p->rates->sortByDesc('effective_date')->first())->rate,
                ];
            });

        $measurements = Measurement::where('company_id', $companyId)->get();
        $customerGroups = CustomerGroup::where('company_id', $companyId)->get();
        $tailors = User::where('company_id', $companyId)
            ->whereIn('role', ['tailor', 'artisan'])
            ->get();

        // Fetch recent orders (last 100)
        $recentOrders = Order::where('company_id', $companyId)
            ->with(['user', 'artisan', 'tailor'])
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        // Fetch accounts
        $accounts = Account::where('company_id', $companyId)->get();

        // Financial Data
        $chartOfAccounts = \App\Models\ChartOfAccount::where('company_id', $companyId)->get();
        $journalEntries = \App\Models\JournalEntry::with(['items.account', 'items.contactable'])
            ->where('company_id', $companyId)
            ->orderByDesc('date')
            ->limit(500)
            ->get();

        // Pre-calculated Reports
        $outstandingOrders = Order::with('user')
            ->whereNotIn('status', ['Delivered', 'Cancelled'])
            ->where('company_id', $companyId)
            ->get();

        $customerBalances = User::where('role', 'customer')
            ->where('company_id', $companyId)
            ->with(['orders', 'customerTransactions'])
            ->get()
            ->map(function($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'total_billed' => $user->total_paid,
                    'total_received' => $user->total_received,
                    'balance' => $user->net_balance
                ];
            })
            ->filter(fn($c) => abs($c['balance']) > 0.01)
            ->values();

        return response()->json([
            'customers' => $customers,
            'products' => $products,
            'measurements' => $measurements,
            'customerGroups' => $customerGroups,
            'tailors' => $tailors,
            'recentOrders' => $recentOrders,
            'accounts' => $accounts,
            'financial' => [
                'chart_of_accounts' => $chartOfAccounts,
                'journal_entries' => $journalEntries
            ],
            'reports' => [
                'outstanding_orders' => $outstandingOrders,
                'customer_balances' => $customerBalances
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }
}
