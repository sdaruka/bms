<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Company;
use App\Models\OrderItem;
use App\Models\JournalEntryItem;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SuperAdminReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:super-admin']);
    }

    public function biDashboard(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfDay()->format('Y-m-d'));

        // 1. Global Metrics (Cross-Company)
        // We use withoutGlobalScopes to bypass TenantScope
        $totalCompanies = Company::count();
        
        $salesData = Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$startDate, $endDate])
            ->selectRaw('SUM(total_amount + discount) as gross_sales, SUM(discount) as total_discounts')
            ->first();

        $totalGrossSales = $salesData->gross_sales ?? 0;
        $totalDiscounts = $salesData->total_discounts ?? 0;
        $netSales = $totalGrossSales - $totalDiscounts;

        $expenseAccountIds = ChartOfAccount::withoutGlobalScopes()
            ->where('type', 'expense')
            ->pluck('id');
            
        $totalExpenses = JournalEntryItem::withoutGlobalScopes()
            ->whereIn('account_id', $expenseAccountIds)
            ->whereHas('journalEntry', function($q) use ($startDate, $endDate) {
                $q->withoutGlobalScopes()->whereBetween('date', [$startDate, $endDate]);
            })
            ->sum('debit');

        $netProfit = $netSales - $totalExpenses;

        // 2. Top Selling Products (Global)
        $topProducts = OrderItem::withoutGlobalScopes()
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(quantity * rate) as total_revenue'))
            ->with(['product' => function($q) {
                $q->withoutGlobalScopes();
            }])
            ->whereHas('order', function($q) use ($startDate, $endDate) {
                $q->withoutGlobalScopes()->whereBetween('order_date', [$startDate, $endDate]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        // 3. Revenue Trends (Monthly)
        $yearStart = Carbon::parse($startDate)->startOfYear();
        $yearEnd = Carbon::parse($endDate)->endOfYear();
        
        $ordersForTrend = Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$yearStart, $yearEnd])
            ->select('order_date', 'total_amount')
            ->get();

        $monthlyRevenue = [];
        foreach ($ordersForTrend as $order) {
            $month = Carbon::parse($order->order_date)->month;
            if (!isset($monthlyRevenue[$month])) {
                $monthlyRevenue[$month] = 0;
            }
            $monthlyRevenue[$month] += $order->total_amount;
        }

        $months = [];
        $revenueValues = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[] = Carbon::create()->month($i)->format('M');
            $revenueValues[] = round($monthlyRevenue[$i] ?? 0, 2);
        }

        // 4. Company Performance
        $companyPerformance = Company::withCount(['orders' => function($q) use ($startDate, $endDate) {
                $q->withoutGlobalScopes()->whereBetween('order_date', [$startDate, $endDate]);
            }])
            ->get()
            ->map(function($company) use ($startDate, $endDate) {
                $revenue = Order::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->whereBetween('order_date', [$startDate, $endDate])
                    ->sum('total_amount');
                return [
                    'name' => $company->name,
                    'orders_count' => $company->orders_count,
                    'revenue' => $revenue
                ];
            })->sortByDesc('revenue')->take(5);

        // 5. SaaS Metrics (Merged)
        $saasTotalRevenue = \App\Models\PaymentTransaction::where('status', 'success')->sum('amount');
        $activeSubscriptions = \App\Models\Subscription::where('status', 'active')->count();
        
        // MRR Calculation
        $mrr = \App\Models\Subscription::where('status', 'active')
            ->with('plan')
            ->get()
            ->sum(function ($sub) {
                $price = $sub->plan->final_price;
                return match ($sub->plan->billing_cycle) {
                    'monthly' => $price,
                    'quarterly' => $price / 3,
                    'yearly' => $price / 12,
                    default => 0,
                };
            });

        $recentTransactions = \App\Models\PaymentTransaction::with(['company', 'invoice'])
            ->latest()
            ->take(5)
            ->get();

        return view('super_admin.bi_dashboard', compact(
            'totalCompanies',
            'totalGrossSales',
            'totalDiscounts',
            'netSales',
            'totalExpenses',
            'netProfit',
            'topProducts',
            'months',
            'revenueValues',
            'companyPerformance',
            'startDate',
            'endDate',
            'saasTotalRevenue',
            'activeSubscriptions',
            'mrr',
            'recentTransactions'
        ));
    }
    public function saasDashboard()
    {
        // 1. Total Revenue (All time)
        $totalRevenue = \App\Models\PaymentTransaction::where('status', 'success')->sum('amount');

        // 2. Active Subscriptions
        $activeSubscriptions = \App\Models\Subscription::where('status', 'active')->count();

        // 3. Total Companies
        $totalCompanies = Company::count();

        // 4. Monthly Recurring Revenue (MRR)
        // Approximate: Sum of active plan prices normalized to monthly
        $mrr = \App\Models\Subscription::where('status', 'active')
            ->with('plan')
            ->get()
            ->sum(function ($sub) {
                $price = $sub->plan->final_price;
                return match ($sub->plan->billing_cycle) {
                    'monthly' => $price,
                    'quarterly' => $price / 3,
                    'yearly' => $price / 12,
                    default => 0,
                };
            });

        // 5. Recent Transactions
        $recentTransactions = \App\Models\PaymentTransaction::with(['company', 'invoice'])
            ->latest()
            ->take(5)
            ->get();

        return view('super_admin.saas_dashboard', compact(
            'totalRevenue',
            'activeSubscriptions',
            'totalCompanies',
            'mrr',
            'recentTransactions'
        ));
    }
}
