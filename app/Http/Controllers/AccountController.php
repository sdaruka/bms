<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Model\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    /**
     * Display the accounts dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    // public function index()
    // {
    //     $account = Account::firstOrCreate(['id' => 1]);
    //     $transactions = $account->transactions()->with(['user', 'customer'])->latest()->take(10)->get();

    //     // Calculate summary data
    //     $totalIncome = $account->transactions()->where('type', 'credit')->sum('amount');
    //     $totalExpenses = $account->transactions()->where('type', 'debit')->sum('amount');
    //     $currentBalance = $totalIncome - $totalExpenses;

    //     return view('accounts.index', compact('account', 'transactions', 'totalIncome', 'totalExpenses', 'currentBalance'));
    // }
public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        // 🟢 EXISTING LOGIC: Get the main account and its transactions (per company)
        $account = Account::firstOrCreate(['company_id' => $companyId]);
        
        $query = $account->transactions()->with(['user', 'customer'])->latest();

        // Apply Filters
        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $transactions = $query->take(10)->get();

        // Calculate summary data from existing transactions (respecting filters for summary?)
        // Usually dashboard summary shows TOTALS, but if we filter, maybe we want filtered totals?
        // Let's make the summary cards respect the filters so the user can see "Income this month" etc.
        
        $summaryQuery = $account->transactions();
        if ($request->filled('start_date')) {
            $summaryQuery->whereDate('date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $summaryQuery->whereDate('date', '<=', $request->end_date);
        }

        // We clone the query for income and expenses to avoid interference
        $incomeQuery = clone $summaryQuery;
        $expenseQuery = clone $summaryQuery;

        $totalIncome = $incomeQuery->where('type', 'credit')->sum('amount');
        $totalExpenses = $expenseQuery->where('type', 'debit')->sum('amount');
        
        // Current Balance should probably always be the REAL current balance of the account, 
        // regardless of filters, unless we want "Balance change during this period".
        // Typically "Current Balance" implies "Right Now". 
        // Let's keep Current Balance as global, but Income/Expense as filtered.
        $currentBalance = $account->balance; // Or calculated from total history if needed, but $account->balance is usually the source of truth.
        // If we want "Net change in period", we can do $totalIncome - $totalExpenses.
        // Let's stick to the requested "search and filter" which usually implies viewing a subset of data.
        // The previous code calculated currentBalance = $totalIncome - $totalExpenses which implies it was calculating it on the fly 
        // based on the *filtered* set if we change $totalIncome/$totalExpenses to be filtered.
        // BUT, the original code:
        // $totalIncome = $account->transactions()->where('type', 'credit')->sum('amount');
        // $totalExpenses = $account->transactions()->where('type', 'debit')->sum('amount');
        // $currentBalance = $totalIncome - $totalExpenses;
        // This suggests the original code was calculating the GLOBAL balance by summing EVERYTHING.
        // If I filter $totalIncome, $currentBalance will be wrong if it's meant to be the account balance.
        // However, if the user wants to see "Profit this month", then ($filteredIncome - $filteredExpenses) is useful.
        // Let's provide both or just keep Current Balance as the actual account balance (which is stored in $account->balance usually, but here it seems calculated).
        // Wait, line 148: $account->balance += $transaction->amount;
        // So $account->balance IS stored. 
        // The original code calculated it dynamically? 
        // Line 28: $currentBalance = $totalIncome - $totalExpenses;
        // This means the previous dev might have been relying on summing transactions.
        // Let's use $account->balance for the "Current Balance" card to be accurate to the real world,
        // and use the filtered sums for Income/Expense cards so they reflect the filter.

        $currentBalance = $account->balance; 

        
        // 🟢 UPDATED LOGIC FOR CUSTOMERS
        $usersWithOutstandingBalance = User::whereHas('customer')
            ->get()
            ->map(function ($user) {
                $user->outstanding_balance = $user->net_balance;
                return $user;
            })
            ->filter(fn ($user) => abs($user->outstanding_balance) > 0.01)
            ->sortByDesc('outstanding_balance');
        
        // 🟢 NEW LOGIC FOR STAFF
        $staffWithTransactions = User::whereIn('role', ['staff', 'artisan', 'tailor'])
            ->get()
            ->map(function ($user) {
                $user->net_payment = $user->net_balance;
                return $user;
            })
            ->filter(fn ($user) => abs($user->net_payment) > 0.01)
            ->sortByDesc('net_payment');

        // 🟢 CALCULATE SUMMARY TOTALS
        $totalReceivables = $usersWithOutstandingBalance->where('outstanding_balance', '>', 0)->sum('outstanding_balance');
        $totalPayables = $staffWithTransactions->where('net_payment', '<', 0)->sum(function($s) {
            return abs($s->net_payment);
        });

        return view('accounts.index', compact(
            'account', 
            'transactions', 
            'totalIncome', 
            'totalExpenses', 
            'currentBalance', 
            'totalReceivables', 
            'totalPayables',
            'usersWithOutstandingBalance', 
            'staffWithTransactions'
        ));
    }
    /**
     * Show the form for creating a new transaction.
     *
     * @return \Illuminate\Http\Response
     */
    public function createTransaction()
    {
        $customers = Customer::with('user')->orderBy('name')->get();
        $staff = User::WhereIn('role', ['artisan', 'tailor', 'staff'])
        ->orderBy('name')->get();
        
        return view('accounts.create-transaction', compact('customers', 'staff'));
    }

    /**
     * Store a newly created transaction in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function storeTransaction(Request $request)
    {
        // Convert dd-mm-yyyy to Y-m-d format for validation and storage
        if ($request->has('date')) {
            $dateParts = explode('-', $request->date);
            if (count($dateParts) === 3) {
                $request->merge(['date' => $dateParts[2] . '-' . $dateParts[1] . '-' . $dateParts[0]]);
            }
        }

        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255',
            'customer_id' => 'nullable|exists:customers,id',
            'user_id' => 'nullable|exists:users,id',
        ]);
        
        $companyId = auth()->user()->company_id;
        $account = Account::firstOrCreate(['company_id' => $companyId]);

        // Wrap in a transaction to ensure atomicity
        DB::transaction(function () use ($request, $account) {
            $transaction = $account->transactions()->create([
                'date' => $request->date,
                'type' => $request->type,
                'amount' => $request->amount,
                'description' => $request->description,
                'customer_id' => $request->customer_id,
                'user_id' => $request->user_id,
            ]);

            // Update account balance
            if ($transaction->type === 'credit') {
                $account->balance += $transaction->amount;
            } else {
                $account->balance -= $transaction->amount;
            }
            $account->save();

            // 🟢 NEW: Create Journal Entry for the Transaction
            $companyId = auth()->user()->company_id;
            $entry = \App\Models\JournalEntry::create([
                'company_id' => $companyId,
                'date' => $transaction->date,
                'description' => $transaction->description ?: ($transaction->type === 'credit' ? 'Credit Transaction' : 'Debit Transaction'),
            ]);

            $transaction->update(['journal_entry_id' => $entry->id]);

            $receivableAccount = \App\Models\ChartOfAccount::where('name', 'Accounts Receivable')->where('company_id', $companyId)->first();
            $payableAccount = \App\Models\ChartOfAccount::where('name', 'Accounts Payable')->where('company_id', $companyId)->first();
            $cashAccount = \App\Models\ChartOfAccount::where('name', 'Cash on Hand')->where('company_id', $companyId)->first();

            if ($transaction->customer_id) {
                // Customer Transaction
                if ($transaction->type === 'credit') {
                    // Payment Received: Debit Cash, Credit AR
                    if ($cashAccount) $entry->items()->create(['account_id' => $cashAccount->id, 'debit' => $transaction->amount, 'credit' => 0]);
                    if ($receivableAccount) $entry->items()->create(['account_id' => $receivableAccount->id, 'debit' => 0, 'credit' => $transaction->amount, 'contactable_id' => $transaction->customer_id, 'contactable_type' => \App\Models\Customer::class]);
                } else {
                    // Refund/Debit: Debit AR, Credit Cash
                    if ($receivableAccount) $entry->items()->create(['account_id' => $receivableAccount->id, 'debit' => $transaction->amount, 'credit' => 0, 'contactable_id' => $transaction->customer_id, 'contactable_type' => \App\Models\Customer::class]);
                    if ($cashAccount) $entry->items()->create(['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $transaction->amount]);
                }
            } elseif ($transaction->user_id) {
                // Staff Transaction
                if ($transaction->type === 'debit') {
                    // Advance/Payment to Staff: Debit AP, Credit Cash
                    if ($payableAccount) $entry->items()->create(['account_id' => $payableAccount->id, 'debit' => $transaction->amount, 'credit' => 0, 'contactable_id' => $transaction->user_id, 'contactable_type' => \App\Models\User::class]);
                    if ($cashAccount) $entry->items()->create(['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $transaction->amount]);
                } else {
                    // Repayment/Credit from Staff: Debit Cash, Credit AP
                    if ($cashAccount) $entry->items()->create(['account_id' => $cashAccount->id, 'debit' => $transaction->amount, 'credit' => 0]);
                    if ($payableAccount) $entry->items()->create(['account_id' => $payableAccount->id, 'debit' => 0, 'credit' => $transaction->amount, 'contactable_id' => $transaction->user_id, 'contactable_type' => \App\Models\User::class]);
                }
            }
        });

        return redirect()->route('accounts.index')
            ->with('success', 'Transaction recorded successfully.');
    }

    /**
     * Display a full history of all transactions.
     *
     * @return \Illuminate\Http\Response
     */
    public function transactionHistory(Request $request)
{
    // Start query with relationships
    $query = Transaction::with(['user', 'customer'])->latest();

    // Apply search filter
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            $q->where('description', 'like', "%{$search}%")
              ->orWhereHas('customer', function ($q2) use ($search) {
                  $q2->where('name', 'like', "%{$search}%");
              })
              ->orWhereHas('user', function ($q3) use ($search) {
                  $q3->where('name', 'like', "%{$search}%");
              });
        });
    }

    // Apply Date Filters
    if ($request->filled('start_date')) {
        $query->whereDate('date', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
        $query->whereDate('date', '<=', $request->end_date);
    }

    // Apply Type Filter
    if ($request->filled('type') && $request->type !== 'all') {
        $query->where('type', $request->type);
    }

    // Paginate after filters
    $transactions = $query->paginate(10);

    return view('accounts.transactions', compact('transactions'));
}
public function customersWithOutstanding(Request $request)
{
    $search = trim($request->get('search', ''));

    $users = User::whereHas('customer')
        ->with(['orders', 'customerTransactions'])
        ->when($search, function ($q) use ($search) {
            $q->where(function ($qq) use ($search) {
                $qq->where('name', 'like', "%{$search}%")
                   ->orWhere('email', 'like', "%{$search}%")
                   ->orWhere('phone', 'like', "%{$search}%");
            });
        })
        ->get()
        ->map(function ($user) {
            $user->outstanding_balance = $user->net_balance;
            return $user;
        })
        ->filter(fn ($user) => abs($user->outstanding_balance) > 0.01)
        ->values(); // reset keys before manual pagination

    // Manual pagination
    $perPage = 10;
    $page = (int) $request->get('page', 1);
    $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
        $users->forPage($page, $perPage),
        $users->count(),
        $perPage,
        $page,
        ['path' => $request->url(), 'query' => $request->query()]
    );

    return view('accounts.customer_outstanding', [
        'usersWithOutstandingBalance' => $paginated
    ]);
}



public function getOutstandingFromCustomer(Customer $customer)
{
    $user = $customer->user;

    if (!$user) {
        return response()->json(['error' => 'No user linked to this customer'], 404);
    }

    $netBilled = $user->orders->sum('total_amount');
    $paid = $customer->user->customerTransactions->where('type', 'credit')->sum('amount');
    $refunds = $customer->user->customerTransactions->where('type', 'debit')->sum('amount');

    $outstanding = $netBilled - $paid + $refunds;

    return response()->json([
        'customer_id' => $customer->id,
        'user_id' => $user->id,
        'outstanding_balance' => $outstanding,
    ]);

}
public function editTransaction(Transaction $transaction)
{
    $customers = Customer::with('user')->orderBy('name')->get();
    $staff = User::whereIn('role', ['artisan', 'tailor', 'staff'])->orderBy('name')->get();

    return view('accounts.edit-transaction', compact('transaction', 'customers', 'staff'));
}
public function updateTransaction(Request $request, Transaction $transaction)
{
    // Convert dd-mm-yyyy to Y-m-d format for validation and storage
    if ($request->has('date')) {
        $dateParts = explode('-', $request->date);
        if (count($dateParts) === 3) {
            $request->merge(['date' => $dateParts[2] . '-' . $dateParts[1] . '-' . $dateParts[0]]);
        }
    }

    $request->validate([
        'date' => 'nullable|date',
        'type' => 'required|in:credit,debit',
        'amount' => 'required|numeric|min:0.01',
        'description' => 'nullable|string|max:255',
        'customer_id' => 'nullable|exists:customers,id',
        'user_id' => 'nullable|exists:users,id',
    ]);
    $companyId = auth()->user()->company_id;
    $account = Account::firstOrCreate(['company_id' => $companyId]);

        // Wrap in a transaction to ensure atomicity
        DB::transaction(function () use ($request, $account, $transaction) {
    $transaction->update([
        'date' => $request->date,
        'type' => $request->type,
        'amount' => $request->amount,
        'description' => $request->description,
        'customer_id' => $request->customer_id,
        'user_id' => $request->user_id,
    ]);

    if ($transaction->type === 'credit') {
        $account->balance += $transaction->amount;
    } else {
        $account->balance -= $transaction->amount;
    }

    $account->save();
});
    $userId = $transaction->user_id ?: ($transaction->customer ? $transaction->customer->user_id : null);

    if ($userId) {
        return redirect()->route('users.ledger', $userId)->with('success', 'Transaction updated successfully.');
    }

    return redirect()->route('accounts.index')->with('success', 'Transaction updated successfully.');
}

public function destroy(Transaction $transaction)
{
     DB::transaction(function () use ($transaction) {
        $companyId = auth()->user()->company_id;
        $account = Account::firstOrCreate(['company_id' => $companyId]);

        // Adjust balance before deleting
        if ($transaction->type === 'credit') {
            $account->balance -= $transaction->amount;
            
            // If linked to an order, decrement the order's received amount
            if ($transaction->order_id) {
                $order = \App\Models\Order::find($transaction->order_id);
                if ($order) {
                    $order->received -= $transaction->amount;
                    $order->save();
                }
            }
        } else {
            $account->balance += $transaction->amount;
        }

        // 🟢 NEW: Delete associated Journal Entry
        if ($transaction->journal_entry_id) {
            \App\Models\JournalEntry::find($transaction->journal_entry_id)?->delete();
        }

        $account->save();
        $transaction->delete();
    });

    return redirect()->route('accounts.index')->with('success', 'Transaction deleted successfully.');
}


}
