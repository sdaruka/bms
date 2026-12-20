<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Services\AttendanceOvertimeCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('check.auth');
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if ($user && !in_array($user->role, ['admin', 'staff'], true)) {
                abort(403, 'Unauthorized access to reports.');
            }
            return $next($request);
        });
    }

    public function index()
    {
        return view('reports.index');
    }

    /**
     * Attendance Report
     */
    public function attendanceReport(Request $request, AttendanceOvertimeCalculator $overtimeCalculator)
    {
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $startDate = Carbon::parse($month)->startOfMonth();
        $endDate = Carbon::parse($month)->endOfMonth();
        $daysInMonth = $startDate->daysInMonth;

        $staff = User::whereIn('role', ['staff', 'tailor', 'artisan'])
            ->where('is_active', true)
            ->with(['attendances' => function($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            }])
            ->orderBy('name')
            ->get();

        foreach ($staff as $user) {
            foreach ($user->attendances as $attendance) {
                if ((int) $attendance->overtime_minutes === 0) {
                    $attendance->overtime_minutes = $overtimeCalculator->calculate(
                        $user,
                        $attendance->date,
                        $attendance->status,
                        $attendance->check_in,
                        $attendance->check_out
                    );
                }
            }
        }

        return view('reports.attendance', compact('staff', 'month', 'daysInMonth', 'startDate'));
    }

    /**
     * Outstanding Orders Report
     */
    public function outstandingOrders(Request $request)
    {
        $query = Order::with('user')
            ->whereHas('user')
            ->whereNotIn('status', ['Delivered', 'Cancelled']);

        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }

        $orders = $query->latest()->paginate(20);

        return view('reports.outstanding_orders', compact('orders'));
    }

    /**
     * Customer Outstanding Balances Report
     */
    public function customerBalances(Request $request)
    {
        // We calculate balance as: (Total Billed + Design) - (Received + Discount)
        // This is a simplified calculation based on the Order model.
        // For a more accurate accounting balance, we would use the Chart of Accounts.
        
        $query = User::where('role', 'customer')
            ->with(['orders', 'customerTransactions']);

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $customers = $query->get()->map(function($user) {
            return (object) [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'total_billed' => $user->total_paid, // Total Billed + Design
                'total_received' => $user->total_received, // Paid - Refunds
                'total_discount' => $user->orders->sum('discount'),
                'balance' => $user->net_balance
            ];
        })->filter(function($c) {
            return abs($c->balance) > 0.01; // Only show non-zero balances
        });

        return view('reports.customer_balances', compact('customers'));
    }

    /**
     * Staff Details Report
     */
    public function staffDetails(Request $request)
    {
        $query = User::whereIn('role', ['staff', 'artisan', 'tailor'])
            ->with(['transactions', 'customerTransactions', 'orders']);

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        // Fetch all to filter by calculated balance (Staff list is usually small)
        $staffCollection = $query->get()->map(function($user) {
            return (object) [
                'id' => $user->id,
                'name' => $user->name,
                'role' => ucfirst($user->role),
                'phone' => $user->phone,
                'total_paid' => $user->total_paid,
                'total_received' => $user->total_received,
                'net_balance' => $user->net_balance
            ];
        })->filter(function($s) {
            return abs($s->net_balance) > 0.01; // Only show non-zero balances
        });

        // Manual Pagination for Staff
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $perPage = 20;
        $items = $staffCollection->forPage($page, $perPage);
        $staff = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $staffCollection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.staff_details', compact('staff'));
    }

    /**
     * Customer Details Report
     */
    public function customerDetails(Request $request)
    {
        $query = User::where('role', 'customer')
            ->with(['orders', 'customerTransactions']);

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        // Database Pagination for Customers (Large dataset)
        $customers = $query->paginate(20);
        
        $customers->through(function($user) {
            return (object) [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'total_billed' => $user->total_paid,
                'total_received' => $user->total_received,
                'total_discount' => $user->orders->sum('discount'),
                'balance' => $user->net_balance
            ];
        });

        return view('reports.customer_details', compact('customers'));
    }

    /**
     * Financial Summary (Profit/Loss)
     */
    public function profitLoss(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // 1. Total Sales (from Orders)
        $salesData = Order::whereBetween('order_date', [$startDate, $endDate])
            ->selectRaw('SUM(total_amount + discount) as gross_sales, SUM(discount) as total_discounts')
            ->first();
            
        $totalGrossSales = $salesData->gross_sales ?? 0;
        $totalDiscounts = $salesData->total_discounts ?? 0;
        $totalSales = $totalGrossSales - $totalDiscounts; // Net Sales

        // 2. Total Expenses (from Journal Entries linked to Expense accounts)
        $expenseAccountIds = ChartOfAccount::where('type', 'expense')->pluck('id');
        $expenseData = JournalEntryItem::whereIn('account_id', $expenseAccountIds)
            ->whereHas('journalEntry', function($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            })
            ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();
        $totalExpenses = ($expenseData->total_debit ?? 0) - ($expenseData->total_credit ?? 0);

        // 3. Total Income (other than sales, if any)
        $incomeAccountIds = ChartOfAccount::where('type', 'income')
            ->where('name', '!=', 'Sales')
            ->where('name', '!=', 'Sales Revenue') // Exclude both to be safe
            ->pluck('id');
        $incomeData = JournalEntryItem::whereIn('account_id', $incomeAccountIds)
            ->whereHas('journalEntry', function($q) use ($startDate, $endDate) {
                $q->whereBetween('date', [$startDate, $endDate]);
            })
            ->selectRaw('SUM(credit) as total_credit, SUM(debit) as total_debit')
            ->first();
        $otherIncome = ($incomeData->total_credit ?? 0) - ($incomeData->total_debit ?? 0);

        $netProfit = ($totalSales + $otherIncome) - $totalExpenses;

        return view('reports.profit_loss', compact(
            'totalGrossSales',
            'totalDiscounts',
            'totalSales', 
            'totalExpenses', 
            'otherIncome', 
            'netProfit', 
            'startDate', 
            'endDate'
        ));
    }

    /**
     * Day Book Report
     */
    public function dayBook(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        $entries = JournalEntry::with(['items.account', 'items.contactable'])
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->orderBy('created_at')
            ->get();

        return view('reports.day_book', compact('entries', 'startDate', 'endDate'));
    }

    /**
     * Trial Balance Report
     */
    public function trialBalance(Request $request)
    {
        $asOfDate = $request->input('as_of_date', Carbon::now()->format('Y-m-d'));

        $accounts = ChartOfAccount::with(['journalEntryItems' => function($q) use ($asOfDate) {
            $q->whereHas('journalEntry', function($sq) use ($asOfDate) {
                $sq->whereDate('date', '<=', $asOfDate);
            });
        }])->get();

        $trialBalance = $accounts->map(function($account) {
            $debits = $account->journalEntryItems->sum('debit');
            $credits = $account->journalEntryItems->sum('credit');
            
            return (object) [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'debit' => $debits,
                'credit' => $credits,
                'net_debit' => $debits > $credits ? $debits - $credits : 0,
                'net_credit' => $credits > $debits ? $credits - $debits : 0,
            ];
        })->filter(function($item) {
            return $item->debit != 0 || $item->credit != 0;
        });

        return view('reports.trial_balance', compact('trialBalance', 'asOfDate'));
    }

    /**
     * Balance Sheet Report
     */
    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->input('as_of_date', Carbon::now()->format('Y-m-d'));

        $accounts = ChartOfAccount::with(['journalEntryItems' => function($q) use ($asOfDate) {
            $q->whereHas('journalEntry', function($sq) use ($asOfDate) {
                $sq->whereDate('date', '<=', $asOfDate);
            });
        }])->get();

        $assets = [];
        $liabilities = [];
        $equity = [];

        foreach ($accounts as $account) {
            $debits = $account->journalEntryItems->sum('debit');
            $credits = $account->journalEntryItems->sum('credit');
            
            $balance = 0;
            if (in_array($account->type, ['asset', 'expense'])) {
                $balance = $debits - $credits;
            } else {
                $balance = $credits - $debits;
            }

            if (abs($balance) < 0.01) continue;

            $item = (object) ['name' => $account->name, 'code' => $account->code, 'balance' => $balance];

            if ($account->type === 'asset') $assets[] = $item;
            elseif ($account->type === 'liability') $liabilities[] = $item;
            elseif ($account->type === 'equity') $equity[] = $item;
            // Income and Expense are typically closed to Equity (Retained Earnings)
            // For a simple real-time balance sheet, we can include them in Equity as "Current Period Profit/Loss"
        }

        // Calculate Net Profit for the period to balance the sheet
        $income = $accounts->where('type', 'income')->map(function($a) use ($asOfDate) {
            return $a->journalEntryItems->sum('credit') - $a->journalEntryItems->sum('debit');
        })->sum();

        $expenses = $accounts->where('type', 'expense')->map(function($a) use ($asOfDate) {
            return $a->journalEntryItems->sum('debit') - $a->journalEntryItems->sum('credit');
        })->sum();

        $netProfit = $income - $expenses;
        if (abs($netProfit) > 0.01) {
            $equity[] = (object) ['name' => 'Current Period Profit/Loss', 'code' => '', 'balance' => $netProfit];
        }

        return view('reports.balance_sheet', compact('assets', 'liabilities', 'equity', 'asOfDate'));
    }
}
