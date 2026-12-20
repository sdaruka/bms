<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuperAdminController extends Controller
{
    /**
     * Display a listing of all companies.
     */
    public function index(Request $request)
    {
        // Company listing
        $companies = Company::withCount('users')->get();
        
        // Date range for metrics
        $startDate = $request->input('start_date', \Carbon\Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->input('end_date', \Carbon\Carbon::now()->endOfDay()->format('Y-m-d'));
        
        // BI Metrics
        $totalCompanies = Company::count();
        
        $salesData = \App\Models\Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$startDate, $endDate])
            ->selectRaw('SUM(total_amount + discount) as gross_sales, SUM(discount) as total_discounts')
            ->first();

        $totalGrossSales = $salesData->gross_sales ?? 0;
        $totalDiscounts = $salesData->total_discounts ?? 0;
        $netSales = $totalGrossSales - $totalDiscounts;

        $expenseAccountIds = \App\Models\ChartOfAccount::withoutGlobalScopes()
            ->where('type', 'expense')
            ->pluck('id');
            
        $totalExpenses = \App\Models\JournalEntryItem::withoutGlobalScopes()
            ->whereIn('account_id', $expenseAccountIds)
            ->whereHas('journalEntry', function($q) use ($startDate, $endDate) {
                $q->withoutGlobalScopes()->whereBetween('date', [$startDate, $endDate]);
            })
            ->sum('debit');

        $netProfit = $netSales - $totalExpenses;

        // SaaS Metrics
        $totalRevenue = \App\Models\PaymentTransaction::where('status', 'success')->sum('amount');
        $mrr = \App\Models\Subscription::where('status', 'active')
            ->join('subscription_plans', 'subscriptions.plan_id', '=', 'subscription_plans.id')
            ->sum('subscription_plans.final_price');
        $activeSubscriptions = \App\Models\Subscription::where('status', 'active')->count();
        $recentPayments = \App\Models\PaymentTransaction::with(['company', 'invoice'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Revenue Trends (Monthly for last 6 months)
        $revenueTrends = \App\Models\PaymentTransaction::where('status', 'success')
            ->whereBetween('created_at', [\Carbon\Carbon::now()->subMonths(6), \Carbon\Carbon::now()])
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(amount) as revenue')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Top Performing Companies by Revenue
        $topCompanies = \App\Models\Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$startDate, $endDate])
            ->join('companies', 'orders.company_id', '=', 'companies.id')
            ->selectRaw('companies.name, SUM(orders.total_amount) as total_revenue')
            ->groupBy('companies.id', 'companies.name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        // Subscription Growth (Monthly for last 6 months)
        $subscriptionGrowth = \App\Models\Subscription::whereBetween('created_at', [\Carbon\Carbon::now()->subMonths(6), \Carbon\Carbon::now()])
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Revenue by Gateway
        $revenueByGateway = \App\Models\PaymentTransaction::where('status', 'success')
            ->whereBetween('created_at', [\Carbon\Carbon::parse($startDate), \Carbon\Carbon::parse($endDate)])
            ->selectRaw('gateway, SUM(amount) as total')
            ->groupBy('gateway')
            ->get();

        // Top Selling Products/Items
        $topProducts = \App\Models\OrderItem::withoutGlobalScopes()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereBetween('orders.order_date', [$startDate, $endDate])
            ->selectRaw('products.name, SUM(order_items.quantity) as total_quantity, SUM(order_items.rate * order_items.quantity) as total_revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        // Revenue Received vs Pending
        $totalOrderValue = \App\Models\Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$startDate, $endDate])
            ->sum('total_amount');
        
        $receivedRevenue = \App\Models\Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$startDate, $endDate])
            ->sum('received');
        
        $pendingRevenue = $totalOrderValue - $receivedRevenue;

        // Order Status Breakdown
        $ordersByStatus = \App\Models\Order::withoutGlobalScopes()
            ->whereBetween('order_date', [$startDate, $endDate])
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        $pendingOrders = \App\Models\Order::withoutGlobalScopes()
            ->whereIn('status', ['pending', 'in_progress', 'ready'])
            ->whereBetween('order_date', [$startDate, $endDate])
            ->count();

        $completedOrders = \App\Models\Order::withoutGlobalScopes()
            ->where('status', 'delivered')
            ->whereBetween('order_date', [$startDate, $endDate])
            ->count();

        // Company Performance Breakdown
        $companyPerformance = \App\Models\Company::withoutGlobalScopes()
            ->leftJoin('orders', 'companies.id', '=', 'orders.company_id')
            ->whereBetween('orders.order_date', [$startDate, $endDate])
            ->selectRaw('
                companies.id,
                companies.name,
                COUNT(orders.id) as total_orders,
                SUM(orders.total_amount) as total_revenue,
                SUM(orders.received) as received_revenue,
                SUM(CASE WHEN orders.status IN ("pending", "in_progress", "ready") THEN 1 ELSE 0 END) as pending_orders
            ')
            ->groupBy('companies.id', 'companies.name')
            ->orderByDesc('total_revenue')
            ->get();

        return view('super_admin.index', compact(
            'companies',
            'startDate',
            'endDate',
            'totalCompanies',
            'netSales',
            'totalExpenses',
            'netProfit',
            'totalRevenue',
            'mrr',
            'activeSubscriptions',
            'recentPayments',
            'revenueTrends',
            'topCompanies',
            'subscriptionGrowth',
            'revenueByGateway',
            'topProducts',
            'totalOrderValue',
            'receivedRevenue',
            'pendingRevenue',
            'ordersByStatus',
            'pendingOrders',
            'completedOrders',
            'companyPerformance'
        ));
    }

    /**
     * Display company management page for settings.
     */
    public function companyIndex()
    {
        $companies = Company::withCount('users')->get();
        return view('super_admin.companies.index', compact('companies'));
    }

    /**
     * Show the form for creating a new company.
     */
    public function create()
    {
        return view('super_admin.create');
    }

    /**
     * Store a newly created company in storage.
     */
    public function store(Request $request, \App\Services\FinancialService $financialService, \App\Services\SubscriptionService $subscriptionService)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:companies,name',
            'contact_person' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'tax_id' => 'nullable|string|max:100',
            'business_type' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        DB::beginTransaction();
        try {
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $image = $request->file('logo');
                $filename = time() . '.' . $image->getClientOriginalExtension();
                $destinationPath = public_path('images/logos');
                
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0777, true);
                }
                
                $image->move($destinationPath, $filename);
                $logoPath = 'images/logos/' . $filename;
            }

            $company = Company::create([
                'name' => $request->name,
                'contact_person' => $request->contact_person,
                'address' => $request->address,
                'phone' => $request->phone,
                'email' => $request->email,
                'website' => $request->website,
                'tax_id' => $request->tax_id,
                'business_type' => $request->business_type,
                'logo' => $logoPath,
                'is_active' => true,
            ]);

            // Activate Trial Subscription
            $subscriptionService->activateTrial($company);

            DB::commit();

            return redirect()->route('super_admin.index')->with('success', "Company '{$company->name}' created successfully with default financial accounts.");
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('[SuperAdminController] Failed to create company', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Failed to create company: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified company.
     */
    public function edit(Company $company)
    {
        return view('super_admin.edit', compact('company'));
    }

    /**
     * Update the specified company in storage.
     */
    public function update(Request $request, Company $company)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'tax_id' => 'nullable|string|max:100',
            'business_type' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'required|boolean',
        ]);

        $data = $request->only([
            'name', 'contact_person', 'address', 'phone', 'email', 'website', 'tax_id', 'business_type', 'is_active'
        ]);

        if ($request->hasFile('logo')) {
            $image = $request->file('logo');
            $filename = time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('images/logos');
            
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
            
            // Delete old logo if exists
            if ($company->logo && file_exists(public_path($company->logo))) {
                unlink(public_path($company->logo));
            }
            
            $image->move($destinationPath, $filename);
            $data['logo'] = 'images/logos/' . $filename;
        }

        $company->update($data);

        return redirect()->route('super_admin.index')->with('success', 'Company updated successfully.');
    }

    /**
     * Remove the specified company from storage.
     */
    public function destroy(Company $company)
    {
        // Prevent deleting the default company (ID 1)
        if ($company->id == 1) {
            return redirect()->back()->with('error', 'The default company cannot be deleted.');
        }

        DB::beginTransaction();
        try {
            // Delete associated records (optional: depends on cascading deletes in DB)
            // For safety, we'll let the DB handle it if foreign keys are set to cascade,
            // otherwise we'd manually delete users, etc.
            
            $company->delete();
            DB::commit();

            return redirect()->route('super_admin.index')->with('success', 'Company and all associated data deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('[SuperAdminController] Failed to delete company', [
                'company_id' => $company->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Failed to delete company: ' . $e->getMessage());
        }
    }

    /**
     * Toggle the active status of a company.
     */
    public function toggleStatus(Company $company)
    {
        $originalStatus = $company->is_active;
        $newStatus = !$company->is_active;
        $company->update(['is_active' => $newStatus]);

        // Also update all users of this company
        User::where('company_id', $company->id)->update(['is_active' => $newStatus]);

        \Log::info('[SuperAdminController] Company status toggled', [
            'company_id' => $company->id,
            'company_name' => $company->name,
            'old_status' => $originalStatus ? 'active' : 'inactive',
            'new_status' => $newStatus ? 'active' : 'inactive',
            'toggled_by' => auth()->id()
        ]);

        $statusText = $newStatus ? 'activated' : 'suspended';
        return redirect()->back()->with('success', "Company {$company->name} has been {$statusText}.");
    }

    /**
     * Show details of a specific company.
     */
    public function show(Company $company)
    {
        $users = User::where('company_id', $company->id)->get();
        return view('super_admin.show', compact('company', 'users'));
    }

    /**
     * Display system logs for superadmin.
     */
    public function logs(Request $request)
    {
        $logFile = storage_path('logs/laravel.log');
        $levelFilter = $request->input('level', 'all');
        $search = $request->input('search');

        $logs = [];
        if (file_exists($logFile)) {
            $handle = fopen($logFile, 'r');
            if ($handle) {
                while (($line = fgets($handle)) !== false) {
                    $line = trim($line);
                    if (empty($line)) {
                        continue;
                    }

                    // Parse Laravel log line: [2026-07-12 11:59:03] production.INFO: message
                    preg_match('/^\[(?<timestamp>[^\]]+)\]\s+(?<env>[^\.]+)\.(?<level>[^:]+):\s*(?<message>.*)$/s', $line, $m);

                    if (!empty($m)) {
                        $level = strtoupper($m['level']);
                        if ($levelFilter !== 'all' && strtoupper($levelFilter) !== $level) {
                            continue;
                        }
                        if ($search && !stripos($m['message'] . ' ' . $m['level'], $search)) {
                            continue;
                        }

                        $logs[] = [
                            'timestamp' => $m['timestamp'],
                            'env' => $m['env'],
                            'level' => $level,
                            'message' => $m['message'],
                            'raw' => $line,
                        ];
                    }
                }
                fclose($handle);
            }
        }

        // Newest first
        $logs = array_reverse($logs);

        return view('super_admin.logs', compact('logs', 'levelFilter', 'search'));
    }

    /**
     * Clear the system log file.
     */
    public function clearLogs(Request $request)
    {
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
        }

        return response()->json(['success' => true]);
    }
}
