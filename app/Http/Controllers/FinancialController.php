<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FinancialController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can access financial module.');
        }

        $companyId = $user->company_id;
        $accounts = ChartOfAccount::where('company_id', $companyId)->orderBy('name')->get();
        $groupAccounts = ChartOfAccount::where('company_id', $companyId)->where('is_group', 1)->orderBy('name')->get();
        return view('financial.index', compact('accounts', 'groupAccounts'));
    }

    public function ledger(ChartOfAccount $account, Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can access financial ledger.');
        }

        if (!$user->is_super_admin && $account->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this account\'s company.');
        }

        $query = JournalEntryItem::with(['journalEntry', 'contactable'])
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });

        if ($request->filled('start_date')) {
            $query->whereHas('journalEntry', function($q) use ($request) {
                $q->where('date', '>=', $request->start_date);
            });
        }

        if ($request->filled('end_date')) {
            $query->whereHas('journalEntry', function($q) use ($request) {
                $q->where('date', '<=', $request->end_date);
            });
        }

        if ($request->filled('contact_id')) {
            [$type, $id] = explode(':', $request->contact_id);
            $contactType = ($type === 'User') ? User::class : Customer::class;
            // Verify the contact belongs to the active company
            $contact = $contactType::find($id);
            if (!$contact || ($contact->company_id ?? null) !== $user->company_id) {
                abort(403, 'Contact does not belong to your company.');
            }
            $query->where('contactable_id', $id)
                  ->where('contactable_type', $contactType);
        }

        if ($request->filled('search')) {
            $query->whereHas('journalEntry', function($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%')
                  ->orWhere('reference_number', 'like', '%' . $request->search . '%');
            });
        }

        $items = $query->orderBy('created_at')->paginate(50); // Order by created_at for chronological ledger

        $customers = Customer::with('user')->orderBy('name')->get();
        $users = User::where('company_id', Auth::user()->company_id)->orderBy('name')->get();

        return view('financial.ledger', compact('account', 'items', 'customers', 'users'));
    }

    public function journalEntries()
    {
        $entries = JournalEntry::with('items.account')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate(20);
            
        return view('financial.journal_entries.index', compact('entries'));
    }

    public function editJournalEntry(JournalEntry $entry)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can access journal entries.');
        }
        if (!$user->is_super_admin && $entry->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this journal entry\'s company.');
        }

        $accounts = ChartOfAccount::where('company_id', $user->company_id)->orderBy('code')->get();
        $entry->load('items');
        return view('financial.journal_entries.edit', compact('entry', 'accounts'));
    }

    public function updateJournalEntry(Request $request, JournalEntry $entry)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can update journal entries.');
        }
        if (!$user->is_super_admin && $entry->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this journal entry\'s company.');
        }

        $request->validate([
            'date' => 'required|date',
            'description' => 'required|string',
            'items' => 'required|array|min:2',
            'items.*.account_id' => ['required', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected account must belong to your company.');
                }
            }],
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
        ]);

        $totalDebit = collect($request->items)->sum('debit');
        $totalCredit = collect($request->items)->sum('credit');

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withErrors(['items' => 'Total Debits (' . number_format($totalDebit, 2) . ') must equal Total Credits (' . number_format($totalCredit, 2) . ').'])->withInput();
        }

        DB::transaction(function () use ($request, $entry) {
            $entry->update([
                'date' => $request->date,
                'description' => $request->description,
            ]);

            $entry->items()->delete();

            foreach ($request->items as $item) {
                if (($item['debit'] ?? 0) > 0 || ($item['credit'] ?? 0) > 0) {
                    $entry->items()->create([
                        'account_id' => $item['account_id'],
                        'debit' => $item['debit'] ?? 0,
                        'credit' => $item['credit'] ?? 0,
                    ]);
                }
            }
        });

        return redirect()->route('financial.journal_entries.index')->with('success', 'Journal entry updated successfully.');
    }

    public function destroyJournalEntry(JournalEntry $entry)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can delete journal entries.');
        }
        if (!$user->is_super_admin && $entry->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this journal entry\'s company.');
        }

        $entry->delete();

        return redirect()->back()->with('success', 'Journal entry deleted successfully.');
    }

    public function createJournalEntry()
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can create journal entries.');
        }

        $accounts = ChartOfAccount::where('company_id', $user->company_id)->orderBy('code')->get();
        $groupAccounts = ChartOfAccount::where('company_id', $user->company_id)->where('is_group', 1)->orderBy('name')->get();
        return view('financial.journal_entries.create', compact('accounts', 'groupAccounts'));
    }

    public function storeJournalEntry(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can create journal entries.');
        }

        $request->validate([
            'date' => 'required|date',
            'description' => 'required|string',
            'items' => 'required|array|min:2',
            'items.*.account_id' => ['required', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected account must belong to your company.');
                }
            }],
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.credit' => 'nullable|numeric|min:0',
        ]);

        $totalDebit = collect($request->items)->sum('debit');
        $totalCredit = collect($request->items)->sum('credit');

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withErrors(['items' => 'Total Debits (' . number_format($totalDebit, 2) . ') must equal Total Credits (' . number_format($totalCredit, 2) . ').'])->withInput();
        }

        DB::transaction(function () use ($request) {
            $entry = JournalEntry::create([
                'company_id' => Auth::user()->company_id,
                'date' => $request->date,
                'description' => $request->description,
            ]);

            foreach ($request->items as $item) {
                if (($item['debit'] ?? 0) > 0 || ($item['credit'] ?? 0) > 0) {
                    $entry->items()->create([
                        'account_id' => $item['account_id'],
                        'debit' => $item['debit'] ?? 0,
                        'credit' => $item['credit'] ?? 0,
                    ]);
                }
            }
        });

        return redirect()->route('financial.journal_entries.index')->with('success', 'Journal entry recorded successfully.');
    }

    public function paySalaryForm()
    {
        $staff = User::whereIn('role', ['staff', 'tailor', 'artisan'])->get();
        $cashAccount = ChartOfAccount::where('name', 'Cash on Hand')->first();
        $salaryAccount = ChartOfAccount::where('name', 'Salary Expense')->first();

        return view('financial.salary_payment.form', compact('staff', 'cashAccount', 'salaryAccount'));
    }

    public function paySalary(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'cash_account_id' => 'required|exists:chart_of_accounts,id',
            'salary_account_id' => 'required|exists:chart_of_accounts,id',
            'description' => 'nullable|string',
        ]);

        $staff = User::find($request->staff_id);
        $description = $request->description ?: "Salary payment to {$staff->name} for " . date('F Y', strtotime($request->date));

        DB::transaction(function () use ($request, $description) {
            $entry = JournalEntry::create([
                'company_id' => Auth::user()->company_id,
                'date' => $request->date,
                'description' => $description,
            ]);

            // Debit Salary Expense
            $entry->items()->create([
                'account_id' => $request->salary_account_id,
                'debit' => $request->amount,
                'credit' => 0,
            ]);

            // Credit Cash on Hand
            $entry->items()->create([
                'account_id' => $request->cash_account_id,
                'debit' => 0,
                'credit' => $request->amount,
            ]);

            // Create Transaction for Staff Report
            \App\Models\Transaction::create([
                'company_id' => Auth::user()->company_id,
                'user_id' => $request->staff_id,
                'account_id' => $request->cash_account_id,
                'date' => $request->date,
                'type' => 'debit',
                'amount' => $request->amount,
                'description' => $description,
            ]);
        });

        return redirect()->route('financial.index')->with('success', 'Salary payment recorded successfully.');
    }

    public function transactions(Request $request)
    {
        $tab = $request->get('tab', 'journal');
        $accounts = ChartOfAccount::orderBy('code')->get();
        
        $query = JournalEntry::with(['items.account', 'items.contactable'])
            ->orderByDesc('date')
            ->orderByDesc('created_at');

        if ($tab === 'receipt') {
            $query->where('reference_number', 'like', 'RCT-%');
        } elseif ($tab === 'payment') {
            $query->where('reference_number', 'like', 'PMT-%');
        } else {
            $query->where(function($q) {
                $q->whereNull('reference_number')
                  ->orWhere(function($sq) {
                      $sq->where('reference_number', 'not like', 'RCT-%')
                         ->where('reference_number', 'not like', 'PMT-%');
                  });
            });
        }

        $entries = $query->paginate(20);

        return view('financial.transactions', compact('tab', 'accounts', 'entries'));
    }

    public function createReceipt()
    {
        $accounts = ChartOfAccount::where('is_group', false)->orderBy('name')->get();
        $cashBankAccounts = ChartOfAccount::where('type', 'asset')
            ->where(function($q) {
                $q->where('name', 'like', '%Cash%')
                  ->orWhere('name', 'like', '%Bank%')
                  ->orWhere('name', 'like', '%Wallet%')
                  ->orWhere('code', 'like', '10%') // Standard range for Cash/Bank
                  ->orWhere('is_system', true); // System accounts like Cash on Hand
            })->orderBy('name')->get();
            
        if ($cashBankAccounts->isEmpty()) {
            $cashBankAccounts = $accounts;
        }
         
        $customers = Customer::with('user')->orderBy('name')->get();
        $users = User::where('company_id', Auth::user()->company_id)->orderBy('name')->get();
        $groupAccounts = ChartOfAccount::where('is_group', 1)->orderBy('name')->get();

        $lastId = JournalEntry::max('id') ?? 0;
        $nextReferenceNumber = 'RCT-' . ($lastId + 1);

        return view('financial.receipts.create', compact('accounts', 'cashBankAccounts', 'customers', 'users', 'groupAccounts', 'nextReferenceNumber'));
    }

    public function storeReceipt(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can create receipts.');
        }

        $request->validate([
            'date' => 'required|date',
            'primary_account_id' => ['required', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected account must belong to your company.');
                }
            }],
            'description' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.particular_id' => 'required|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'nullable|string',
        ]);

        try {
            $companyId = $user->company_id;
            $receivableAccount = ChartOfAccount::where('name', 'Accounts Receivable')->where('company_id', $companyId)->first();
            $payableAccount = ChartOfAccount::where('name', 'Accounts Payable')->where('company_id', $companyId)->first();

            DB::transaction(function () use ($request, $receivableAccount, $payableAccount) {
                $entry = JournalEntry::create([
                    'company_id' => Auth::user()->company_id,
                    'date' => $request->date,
                    'description' => $request->description ?: 'Receipt Voucher',
                    // 'reference_number' will be set after creation to use the ID
                ]);

                // Update reference number with ID
                $entry->update(['reference_number' => 'RCT-' . $entry->id]);

                $totalAmount = 0;
                foreach ($request->items as $item) {
                    $totalAmount += $item['amount'];
                    
                    $accountId = null;
                    $contactId = null;
                    $contactType = null;
                    
                    [$type, $id] = explode(':', $item['particular_id']);
                    
                    if ($type === 'Account') {
                        $accountId = $id;
                    } elseif ($type === 'Customer') {
                        $accountId = $receivableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = Customer::class;
                    } elseif ($type === 'User') {
                        $accountId = $payableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = User::class;
                    }

                    $entry->items()->create([
                        'account_id' => $accountId,
                        'debit' => 0,
                        'credit' => $item['amount'],
                        'description' => $item['description'] ?? null,
                        'contactable_id' => $contactId,
                        'contactable_type' => $contactType,
                    ]);

                    // 🟢 SYNC WITH LEGACY TRANSACTIONS TABLE
                    if ($contactId) {
                        \App\Models\Transaction::create([
                            'company_id' => Auth::user()->company_id,
                            'date' => $request->date,
                            'type' => 'credit', // Receipt is a credit to the contact (Customer/Staff)
                            'description' => ($item['description'] ?? 'Receipt') . ' (Synced)',
                            'amount' => $item['amount'],
                            'customer_id' => ($contactType === Customer::class) ? $contactId : null,
                            'user_id' => ($contactType === User::class) ? $contactId : Auth::id(),
                            'account_id' => $request->primary_account_id,
                            'journal_entry_id' => $entry->id,
                        ]);
                    }
                }

                $entry->items()->create([
                    'account_id' => $request->primary_account_id,
                    'debit' => $totalAmount,
                    'credit' => 0,
                ]);
            });

            return redirect()->route('financial.transactions', ['tab' => 'receipt'])->with('success', 'Receipt recorded successfully.');
        } catch (\Exception $e) {
            \Log::error('Failed to store receipt: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return redirect()->back()->withInput()->with('error', 'Failed to record receipt: ' . $e->getMessage());
        }
    }

    public function createPayment()
    {
        $accounts = ChartOfAccount::where('is_group', false)->orderBy('name')->get();
        $cashBankAccounts = ChartOfAccount::where('type', 'asset')
            ->where(function($q) {
                $q->where('name', 'like', '%Cash%')
                  ->orWhere('name', 'like', '%Bank%')
                  ->orWhere('name', 'like', '%Wallet%')
                  ->orWhere('code', 'like', '10%')
                  ->orWhere('is_system', true);
            })->orderBy('name')->get();
            
        if ($cashBankAccounts->isEmpty()) {
            $cashBankAccounts = $accounts;
        }

        $customers = Customer::with('user')->orderBy('name')->get();
        $users = User::where('company_id', Auth::user()->company_id)->orderBy('name')->get();
        $groupAccounts = ChartOfAccount::where('is_group', 1)->orderBy('name')->get();

        $lastId = JournalEntry::max('id') ?? 0;
        $nextReferenceNumber = 'PMT-' . ($lastId + 1);

        return view('financial.payments.create', compact('accounts', 'cashBankAccounts', 'customers', 'users', 'groupAccounts', 'nextReferenceNumber'));
    }

    public function storePayment(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can create payments.');
        }

        $request->validate([
            'date' => 'required|date',
            'primary_account_id' => ['required', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected account must belong to your company.');
                }
            }],
            'description' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.particular_id' => 'required|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'nullable|string',
        ]);

        try {
            $companyId = $user->company_id;
            $receivableAccount = ChartOfAccount::where('name', 'Accounts Receivable')->where('company_id', $companyId)->first();
            $payableAccount = ChartOfAccount::where('name', 'Accounts Payable')->where('company_id', $companyId)->first();

            DB::transaction(function () use ($request, $receivableAccount, $payableAccount) {
                $entry = JournalEntry::create([
                    'company_id' => Auth::user()->company_id,
                    'date' => $request->date,
                    'description' => $request->description ?: 'Payment Voucher',
                    // 'reference_number' will be set after creation to use the ID
                ]);

                // Update reference number with ID
                $entry->update(['reference_number' => 'PMT-' . $entry->id]);

                $totalAmount = 0;
                foreach ($request->items as $item) {
                    $totalAmount += $item['amount'];
                    
                    $accountId = null;
                    $contactId = null;
                    $contactType = null;
                    
                    [$type, $id] = explode(':', $item['particular_id']);
                    
                    if ($type === 'Account') {
                        $accountId = $id;
                    } elseif ($type === 'Customer') {
                        $accountId = $receivableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = Customer::class;
                    } elseif ($type === 'User') {
                        $accountId = $payableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = User::class;
                    }

                    $entry->items()->create([
                        'account_id' => $accountId,
                        'debit' => $item['amount'],
                        'credit' => 0,
                        'description' => $item['description'] ?? null,
                        'contactable_id' => $contactId,
                        'contactable_type' => $contactType,
                    ]);

                    // 🟢 SYNC WITH LEGACY TRANSACTIONS TABLE
                    if ($contactId) {
                        \App\Models\Transaction::create([
                            'company_id' => Auth::user()->company_id,
                            'date' => $request->date,
                            'type' => 'debit', // Payment is a debit to the contact (Customer/Staff)
                            'description' => ($item['description'] ?? 'Payment') . ' (Synced)',
                            'amount' => $item['amount'],
                            'customer_id' => ($contactType === Customer::class) ? $contactId : null,
                            'user_id' => ($contactType === User::class) ? $contactId : Auth::id(),
                            'account_id' => $request->primary_account_id,
                            'journal_entry_id' => $entry->id,
                        ]);
                    }
                }

                $entry->items()->create([
                    'account_id' => $request->primary_account_id,
                    'debit' => 0,
                    'credit' => $totalAmount,
                ]);
            });

            return redirect()->route('financial.transactions', ['tab' => 'payment'])->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            \Log::error('Failed to store payment: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return redirect()->back()->withInput()->with('error', 'Failed to record payment: ' . $e->getMessage());
        }
    }

    public function editReceipt(JournalEntry $entry)
    {
        $accounts = ChartOfAccount::where('is_group', false)->orderBy('name')->get();
        $cashBankAccounts = ChartOfAccount::where('type', 'asset')
            ->where(function($q) {
                $q->where('name', 'like', '%Cash%')
                  ->orWhere('name', 'like', '%Bank%')
                  ->orWhere('name', 'like', '%Wallet%')
                  ->orWhere('code', 'like', '10%')
                  ->orWhere('is_system', true);
            })->orderBy('name')->get();
            
        if ($cashBankAccounts->isEmpty()) {
            $cashBankAccounts = $accounts;
        }

        $customers = Customer::with('user')->orderBy('name')->get();
        $users = User::where('company_id', Auth::user()->company_id)->orderBy('name')->get();
        $groupAccounts = ChartOfAccount::where('is_group', 1)->orderBy('name')->get();
        
        $entry->load('items.account', 'items.contactable');
        
        return view('financial.receipts.edit', compact('entry', 'accounts', 'cashBankAccounts', 'customers', 'users', 'groupAccounts'));
    }

    public function updateReceipt(Request $request, JournalEntry $entry)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can update receipts.');
        }
        if (!$user->is_super_admin && $entry->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this journal entry\'s company.');
        }

        $request->validate([
            'date' => 'required|date',
            'primary_account_id' => ['required', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected account must belong to your company.');
                }
            }],
            'description' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.particular_id' => 'required|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'nullable|string',
        ]);

        try {
            $companyId = $user->company_id;
            $receivableAccount = ChartOfAccount::where('name', 'Accounts Receivable')->where('company_id', $companyId)->first();
            $payableAccount = ChartOfAccount::where('name', 'Accounts Payable')->where('company_id', $companyId)->first();

            DB::transaction(function () use ($request, $entry, $receivableAccount, $payableAccount) {
                // Delete old synced transactions
                \App\Models\Transaction::where('journal_entry_id', $entry->id)->delete();
                
                // Delete old items
                $entry->items()->delete();
                
                // Update entry
                $entry->update([
                    'date' => $request->date,
                    'description' => $request->description ?: 'Receipt Voucher',
                ]);

                $totalAmount = 0;
                foreach ($request->items as $item) {
                    $totalAmount += $item['amount'];
                    
                    $accountId = null;
                    $contactId = null;
                    $contactType = null;
                    
                    [$type, $id] = explode(':', $item['particular_id']);
                    
                    if ($type === 'Account') {
                        $accountId = $id;
                    } elseif ($type === 'Customer') {
                        $accountId = $receivableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = Customer::class;
                    } elseif ($type === 'User') {
                        $accountId = $payableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = User::class;
                    }

                    $entry->items()->create([
                        'account_id' => $accountId,
                        'debit' => 0,
                        'credit' => $item['amount'],
                        'description' => $item['description'] ?? null,
                        'contactable_id' => $contactId,
                        'contactable_type' => $contactType,
                    ]);

                    // Sync with legacy transactions table
                    if ($contactId) {
                        \App\Models\Transaction::create([
                            'company_id' => Auth::user()->company_id,
                            'date' => $request->date,
                            'type' => 'credit',
                            'description' => ($item['description'] ?? 'Receipt') . ' (Synced)',
                            'amount' => $item['amount'],
                            'customer_id' => ($contactType === Customer::class) ? $contactId : null,
                            'user_id' => ($contactType === User::class) ? $contactId : Auth::id(),
                            'account_id' => $request->primary_account_id,
                            'journal_entry_id' => $entry->id,
                        ]);
                    }
                }

                $entry->items()->create([
                    'account_id' => $request->primary_account_id,
                    'debit' => $totalAmount,
                    'credit' => 0,
                ]);
            });

            return redirect()->route('financial.transactions', ['tab' => 'receipt'])->with('success', 'Receipt updated successfully.');
        } catch (\Exception $e) {
            \Log::error('Failed to update receipt: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all(),
                'entry' => $entry->id
            ]);
            return redirect()->back()->withInput()->with('error', 'Failed to update receipt: ' . $e->getMessage());
        }
    }

    public function editPayment(JournalEntry $entry)
    {
        $accounts = ChartOfAccount::where('is_group', false)->orderBy('name')->get();
        $cashBankAccounts = ChartOfAccount::where('type', 'asset')
            ->where(function($q) {
                $q->where('name', 'like', '%Cash%')
                  ->orWhere('name', 'like', '%Bank%')
                  ->orWhere('name', 'like', '%Wallet%')
                  ->orWhere('code', 'like', '10%')
                  ->orWhere('is_system', true);
            })->orderBy('name')->get();
            
        if ($cashBankAccounts->isEmpty()) {
            $cashBankAccounts = $accounts;
        }

        $customers = Customer::with('user')->orderBy('name')->get();
        $users = User::where('company_id', Auth::user()->company_id)->orderBy('name')->get();
        $groupAccounts = ChartOfAccount::where('is_group', 1)->orderBy('name')->get();
        
        $entry->load('items.account', 'items.contactable');
        
        return view('financial.payments.edit', compact('entry', 'accounts', 'cashBankAccounts', 'customers', 'users', 'groupAccounts'));
    }

    public function updatePayment(Request $request, JournalEntry $entry)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can update payments.');
        }
        if (!$user->is_super_admin && $entry->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this journal entry\'s company.');
        }

        $request->validate([
            'date' => 'required|date',
            'primary_account_id' => ['required', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected account must belong to your company.');
                }
            }],
            'description' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.particular_id' => 'required|string',
            'items.*.amount' => 'required|numeric|min:0.01',
            'items.*.description' => 'nullable|string',
        ]);

        try {
            $companyId = $user->company_id;
            $receivableAccount = ChartOfAccount::where('name', 'Accounts Receivable')->where('company_id', $companyId)->first();
            $payableAccount = ChartOfAccount::where('name', 'Accounts Payable')->where('company_id', $companyId)->first();

            DB::transaction(function () use ($request, $entry, $receivableAccount, $payableAccount) {
                // Delete old synced transactions
                \App\Models\Transaction::where('journal_entry_id', $entry->id)->delete();
                
                // Delete old items
                $entry->items()->delete();
                
                // Update entry
                $entry->update([
                    'date' => $request->date,
                    'description' => $request->description ?: 'Payment Voucher',
                ]);

                $totalAmount = 0;
                foreach ($request->items as $item) {
                    $totalAmount += $item['amount'];
                    
                    $accountId = null;
                    $contactId = null;
                    $contactType = null;
                    
                    [$type, $id] = explode(':', $item['particular_id']);
                    
                    if ($type === 'Account') {
                        $accountId = $id;
                    } elseif ($type === 'Customer') {
                        $accountId = $receivableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = Customer::class;
                    } elseif ($type === 'User') {
                        $accountId = $payableAccount->id ?? null;
                        $contactId = $id;
                        $contactType = User::class;
                    }

                    $entry->items()->create([
                        'account_id' => $accountId,
                        'debit' => $item['amount'],
                        'credit' => 0,
                        'description' => $item['description'] ?? null,
                        'contactable_id' => $contactId,
                        'contactable_type' => $contactType,
                    ]);

                    // Sync with legacy transactions table
                    if ($contactId) {
                        \App\Models\Transaction::create([
                            'company_id' => Auth::user()->company_id,
                            'date' => $request->date,
                            'type' => 'debit',
                            'description' => ($item['description'] ?? 'Payment') . ' (Synced)',
                            'amount' => $item['amount'],
                            'customer_id' => ($contactType === Customer::class) ? $contactId : null,
                            'user_id' => ($contactType === User::class) ? $contactId : Auth::id(),
                            'account_id' => $request->primary_account_id,
                            'journal_entry_id' => $entry->id,
                        ]);
                    }
                }

                $entry->items()->create([
                    'account_id' => $request->primary_account_id,
                    'debit' => 0,
                    'credit' => $totalAmount,
                ]);
            });

            return redirect()->route('financial.transactions', ['tab' => 'payment'])->with('success', 'Payment updated successfully.');
        } catch (\Exception $e) {
            \Log::error('Failed to update payment: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all(),
                'entry' => $entry->id
            ]);
            return redirect()->back()->withInput()->with('error', 'Failed to update payment: ' . $e->getMessage());
        }
    }


    public function createAccount()
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can create accounts.');
        }

        $accounts = ChartOfAccount::where('company_id', $user->company_id)->where('is_group', 1)->orderBy('name')->get();
        return view('financial.accounts.create', compact('accounts'));
    }

    public function storeAccount(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can create accounts.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'type' => 'required|in:asset,liability,equity,income,expense',
            'parent_id' => ['nullable', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected parent account must belong to your company.');
                }
            }],
            'is_group' => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);

        $code = $request->code;
        if (empty($code)) {
            $prefix = [
                'asset' => '1',
                'liability' => '2',
                'equity' => '3',
                'income' => '4',
                'expense' => '5',
            ][$request->type];

            $lastAccount = ChartOfAccount::where('type', $request->type)
                ->where('code', 'like', $prefix . '%')
                ->orderBy('code', 'desc')
                ->first();

            if ($lastAccount && is_numeric($lastAccount->code)) {
                $code = (int)$lastAccount->code + 1;
            } else {
                $code = $prefix . '001';
            }
        }

        ChartOfAccount::create([
            'company_id' => Auth::user()->company_id,
            'name' => $request->name,
            'code' => $code,
            'type' => $request->type,
            'parent_id' => $request->parent_id,
            'is_group' => $request->has('is_group'),
            'description' => $request->description,
            'is_system' => false,
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Account created successfully.']);
        }

        return redirect()->route('financial.index')->with('success', 'Account created successfully.');
    }

    public function editAccount(ChartOfAccount $account)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can edit accounts.');
        }
        if (!$user->is_super_admin && $account->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this account\'s company.');
        }

        $accounts = ChartOfAccount::where('company_id', $user->company_id)->where('id', '!=', $account->id)->where('is_group', 1)->orderBy('name')->get();
        $groupAccounts = ChartOfAccount::where('company_id', $user->company_id)->where('is_group', 1)->orderBy('name')->get();
        return view('financial.accounts.edit', compact('account', 'accounts', 'groupAccounts'));
    }

    public function updateAccount(Request $request, ChartOfAccount $account)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can update accounts.');
        }
        if (!$user->is_super_admin && $account->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this account\'s company.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'type' => 'required|in:asset,liability,equity,income,expense',
            'parent_id' => ['nullable', 'exists:chart_of_accounts,id', function ($attribute, $value, $fail) use ($user) {
                $account = ChartOfAccount::find($value);
                if (!$account || $account->company_id !== $user->company_id) {
                    $fail('The selected parent account must belong to your company.');
                }
            }],
            'description' => 'nullable|string',
        ]);
        // log::info($request->all()); 
        $data = $request->only(['name', 'code', 'type', 'parent_id', 'description']);
        $data['is_group'] = $request->has('is_group');
        
        $account->update($data);

        return redirect()->route('financial.index')->with('success', 'Account updated successfully.');
    }

    public function destroyAccount(ChartOfAccount $account)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->is_super_admin) {
            abort(403, 'Only admin can delete accounts.');
        }
        if (!$user->is_super_admin && $account->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this account\'s company.');
        }

        if ($account->is_system) {
            return redirect()->back()->with('error', 'System accounts cannot be deleted.');
        }

        if ($account->journalEntryItems()->exists()) {
            return redirect()->back()->with('error', 'Account cannot be deleted because it has transactions.');
        }

        $account->delete();

        return redirect()->route('financial.index')->with('success', 'Account deleted successfully.');
    }
}
