@extends('layouts.main')

@section('title', 'Accounts Dashboard')

@section('content')
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Accounts Dashboard</h2>
            <a href="{{ route('accounts.create') }}" class="btn btn-outline-warning">
                <i class="fas fa-plus me-2"></i> New Transaction
            </a>
        </div>

        @if ($message = Session::get('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ $message }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Filter Form --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form action="{{ route('accounts.index') }}" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="{{ request('start_date') }}">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="{{ request('end_date') }}">
                    </div>
                    <div class="col-md-3">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="all" {{ request('type') == 'all' ? 'selected' : '' }}>All</option>
                            <option value="credit" {{ request('type') == 'credit' ? 'selected' : '' }}>Credit (Income)</option>
                            <option value="debit" {{ request('type') == 'debit' ? 'selected' : '' }}>Debit (Expense)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="card-title text-muted">Current Balance</h5>
                        <h2 class="card-text fw-bold">Rs. {{ number_format($currentBalance, 2) }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body text-success">
                        <h5 class="card-title text-muted">Total Income</h5>
                        <h2 class="card-text fw-bold">Rs. {{ number_format($totalIncome, 2) }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body text-danger">
                        <h5 class="card-title text-muted">Total Expenses</h5>
                        <h2 class="card-text fw-bold">Rs. {{ number_format($totalExpenses, 2) }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 h-100 border-start border-primary border-4">
                    <div class="card-body">
                        <h5 class="card-title text-muted">Total Receivables (Customers)</h5>
                        <h2 class="card-text fw-bold text-primary">Rs. {{ number_format($totalReceivables, 2) }}</h2>
                        <p class="text-muted mb-0 small">Money owed to you by customers</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0 h-100 border-start border-danger border-4">
                    <div class="card-body">
                        <h5 class="card-title text-muted">Total Payables (Staff)</h5>
                        <h2 class="card-text fw-bold text-danger">Rs. {{ number_format($totalPayables, 2) }}</h2>
                        <p class="text-muted mb-0 small">Money you owe to staff</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Transactions</h5>
                <a href="{{ route('accounts.transactions') }}" class="btn btn-sm btn-outline-light">
                    View All
                </a>
            </div>
            <div class="card-body">
                @forelse ($transactions as $transaction)
                    {{-- @dd($transaction); --}}
                    <div class="card mb-3 shadow-sm border-0">
                        <div class="card-body">
                            <div class="row g-3 align-items-center">
                                <div class="col-6 col-md-3">
                                    <strong>Date:</strong><br>
                                    {{ $transaction->date ? \Carbon\Carbon::parse($transaction->date)->format('d/m/Y') : $transaction->created_at->format('d/m/Y') }}
                                </div>
                                <div class="col-6 col-md-3">
                                    <strong>Amount:</strong><br>
                                    <span class="{{ $transaction->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                        {{ $transaction->type === 'credit' ? '+' : '-' }}Rs.
                                        {{ number_format($transaction->amount, 2) }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <strong>Type:</strong><br>
                                    <span class="badge {{ $transaction->type === 'credit' ? 'bg-success' : 'bg-danger' }}">
                                        {{ ucfirst($transaction->type) }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <strong>Related To:</strong><br>
                                    @if ($transaction->customer)
                                        Customer: <a
                                            href="{{ route('users.ledger', $transaction->customer->user_id) }}">{{ $transaction->customer->name }}</a>
                                    @elseif ($transaction->user)
                                        Staff: <a
                                            href="{{ route('users.ledger', $transaction->user_id) }}">{{ $transaction->user->name }}</a>
                                    @else
                                        N/A
                                    @endif
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col">
                                    <strong>Description:</strong><br>
                                    {{ $transaction->description ?? 'N/A' }}
                                </div>
                                <div class="col-auto text-end">
                                    @if ($transaction->customer)
                                        <a href="{{ route('users.ledger', $transaction->customer->user_id) }}"
                                            class="btn btn-sm btn-outline-secondary me-1" data-bs-toggle="tooltip"
                                            title="View Transaction">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @elseif ($transaction->user)
                                        <a href="{{ route('users.ledger', $transaction->user_id) }}"
                                            class="btn btn-sm btn-outline-secondary me-1" data-bs-toggle="tooltip"
                                            title="View Transaction">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('transactions.edit', $transaction->id) }}"
                                        class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="tooltip"
                                        title="Edit Transaction">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if (Auth::user()->role === 'admin')
                                        <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST"
                                            class="d-inline-block"
                                            onsubmit="return confirm('Are you sure you want to delete this transaction?');">
                                            @csrf
                                             @method('DELETE') 
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="tooltip" title="Delete Transaction">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted">No transactions found.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-dark text-white  d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Customers with Outstanding Balances</h5>
                <a href="{{ route('accounts.customerwithoutsanding') }}" class="btn btn-sm btn-outline-light">
                    View All
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                   @forelse ($usersWithOutstandingBalance as $user)
        <div class="col-12 col-md-6 col-lg-3">
            <div class="card h-100 border-0 shadow-sm rounded-4 
                        @if($loop->even) bg-warning-subtle @else bg-info-subtle @endif 
                        transition-all"
                 style="transition: transform 0.2s ease, box-shadow 0.2s ease;"
                 onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 6px 16px rgba(0,0,0,0.15)'"
                 onmouseout="this.style.transform=''; this.style.boxShadow='';">
                
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">
                            <i class="fa fa-user-circle me-2 text-primary"></i>
                            {{ $user->name }}
                        </h6>
                        <span class="badge bg-danger-subtle text-danger fw-bold">
                            Due
                        </span>
                    </div>

                    <p class="mb-3 fs-5 fw-semibold text-danger">
                        Rs. {{ number_format($user->outstanding_balance, 2) }}
                    </p>

                    <a href="{{ route('users.ledger', $user->id) }}"
                       class="btn btn-sm btn-outline-dark rounded-pill px-3">
                        <i class="fa fa-eye me-1"></i> View Ledger
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center text-muted">
            <i class="fa fa-check-circle me-2"></i> No customers with outstanding balances.
        </div>
    @endforelse
                </div>
            </div>
        </div>

        {{-- 🟢 Corrected Section for Staff Payments & Advances --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">Staff Payments & Advances</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
    @forelse ($staffWithTransactions as $staff)
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-1">{{ $staff->name }}</h6>
                    <p class="mb-2">
                        @if ($staff->net_payment > 0)
                            <span class="text-success fw-bold">
                                Rs. {{ number_format($staff->net_payment, 2) }}
                            </span>
                        @elseif ($staff->net_payment < 0)
                            <span class="text-danger fw-bold">
                                Rs. {{ number_format(abs($staff->net_payment), 2) }}
                            </span>
                        @else
                            <span class="text-muted">Rs. 0.00</span>
                        @endif
                    </p>
                    <a href="{{ route('users.ledger', $staff->id) }}" 
                       class="btn btn-sm btn-outline-primary">
                        View Ledger
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center text-muted">
            No staff transactions found.
        </div>
    @endforelse
</div>

            </div>
        </div>
    </div>
    {{-- <script>
    document.addEventListener('DOMContentLoaded', function () {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
</script> --}}

@endsection
