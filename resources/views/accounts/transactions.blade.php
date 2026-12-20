@extends('layouts.main')

@section('title', 'Transaction History')

@section('content')

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Transaction History</h2>
        <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
        </a>
    </div>

    {{-- ✅ Search & Filter Form --}}
    <form method="GET" action="{{ route('accounts.transactions') }}" class="mb-4">
        <div class="row g-2">
            {{-- Search --}}
            <div class="col-md-4">
                <div class="input-group">
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control" placeholder="Search transactions...">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            {{-- Date Filters --}}
            <div class="col-md-3">
                <input type="date" class="form-control" name="start_date" value="{{ request('start_date') }}" placeholder="Start Date" aria-label="Start Date">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control" name="end_date" value="{{ request('end_date') }}" placeholder="End Date" aria-label="End Date">
            </div>
            {{-- Type Filter --}}
            <div class="col-md-2">
                <select class="form-select" name="type">
                    <option value="all" {{ request('type') == 'all' ? 'selected' : '' }}>All Types</option>
                    <option value="credit" {{ request('type') == 'credit' ? 'selected' : '' }}>Credit</option>
                    <option value="debit" {{ request('type') == 'debit' ? 'selected' : '' }}>Debit</option>
                </select>
            </div>
        </div>
        <div class="mt-2">
             @if(request('search') || request('start_date') || request('end_date') || (request('type') && request('type') !== 'all'))
                <a href="{{ route('accounts.transactions') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
            @endif
        </div>
    </form>

    @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ $message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-3">
        @forelse ($transactions as $transaction)
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-sm border-0 h-100 rounded-3">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-muted">
                                {{ $transaction->created_at->format('d/m/Y') }}
                            </span>
                            <span class="badge {{ $transaction->type === 'credit' ? 'bg-success' : 'bg-danger' }}">
                                {{ ucfirst($transaction->type) }}
                            </span>
                        </div>

                        <h6 class="fw-bold mb-2">{{ $transaction->description ?? 'N/A' }}</h6>

                        <p class="mb-2 {{ $transaction->type === 'credit' ? 'text-success' : 'text-danger' }}">
                            {{ $transaction->type === 'credit' ? '+' : '-' }}
                            Rs. {{ number_format($transaction->amount, 2) }}
                        </p>

                        <p class="small text-muted mb-3">
                            @if($transaction->customer)
                                Customer: {{ $transaction->customer->name }}
                            @elseif($transaction->user)
                                Staff: {{ $transaction->user->name }}
                            @else
                                N/A
                            @endif
                        </p>

                        <div class="mt-auto d-flex gap-3">
                            {{-- View --}}
                            @if ($transaction->customer)
                                <a href="{{ route('users.ledger', $transaction->customer->user_id) }}"
                                   class="btn btn-sm btn-outline-primary" title="View Ledger">
                                    <i class="fas fa-eye"></i>
                                </a>
                            @elseif ($transaction->user)
                                <a href="{{ route('users.ledger', $transaction->user_id) }}"
                                   class="btn btn-sm btn-outline-primary" title="View Ledger">
                                    <i class="fas fa-eye"></i>
                                </a>
                            @else
                                <a href="#" class="btn btn-sm btn-outline-secondary disabled" title="No Linked User">
                                    <i class="fas fa-eye-slash"></i>
                                </a>
                            @endif

                            {{-- Edit --}}
                            @if(auth()->user() && auth()->user()->role != 'customer')
                            <a href="{{ route('transactions.edit', $transaction->id) }}"
                               class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-edit"></i>
                            </a>
                            @endif
                            {{--Delete--}}
                             @if(auth()->user() && auth()->user()->role === 'admin')
                                <form action="{{ route('transactions.destroy', $transaction->id) }}"
                                      method="POST" onsubmit="return confirm('Are you sure?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endif
                            
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">
                    No transactions found.
                </div>
            </div>
        @endforelse
    </div>
    <div class="mt-4 d-flex justify-content-center align-items-center w-100">
        {{ $transactions->withQueryString()->links('pagination.custom') }}
    </div>
</div>
@endsection