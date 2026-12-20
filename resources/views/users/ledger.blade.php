@extends('layouts.main')

@section('title', 'Ledger for ' . $user->name)

@section('content')
    <style>
        .ledger-table>.row,
        .ledger-table>.card {
            transition: background-color 0.2s ease-in-out;
        }

        .ledger-table>.row:nth-of-type(odd),
        .ledger-table>.card:nth-of-type(odd) {
            background-color: #f9f9f9;
        }

        .ledger-table>.row:nth-of-type(even),
        .ledger-table>.card:nth-of-type(even) {
            background-color: #ffffff;
        }

        .ledger-table>.row:hover,
        .ledger-table>.card:hover {
            background-color: #f1f7ff;
        }
    </style>

    <div class="container-fluid py-4">
        {{-- <h1 class="mb-4">Ledger for {{ $user->name }}</h1> --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mb-0">Ledger for {{ $user->name }}</h1>
            <a href="{{ route('users.ledger.print', $user) }}" class="btn btn-primary">
                {{-- You might need to add Font Awesome if it's not already in your layout --}}
                <i class="fa fa-print"></i>
                Print Ledger
            </a>
        </div>

        {{-- Filter Form --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form action="{{ route('users.ledger', $user->id) }}" method="GET" class="row g-3 align-items-end">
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
                            <option value="credit" {{ request('type') == 'credit' ? 'selected' : '' }}>Credit (Payments/Repayments)</option>
                            <option value="debit" {{ request('type') == 'debit' ? 'selected' : '' }}>Debit (Orders/Refunds/Advances)</option>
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
        <div class="row g-3 d-flex justify-content-between align-items-center mb-3 fw-bold border-bottom pb-2">

            <!-- Header Row (visible only on md and above) -->
            <div class="d-none d-md-flex row fw-bold border-bottom py-2 bg-light">
                <div class="col-md-2">Date</div>
                <div class="col-md-3">Description</div>
                <div class="col-md-2 text-end">Debit</div>
                <div class="col-md-2 text-end">Credit</div>
                <div class="col-md-2 text-end">Balance</div>
                <div class="col-md-1 text-center">Action</div>
            </div>

            <div class="ledger-table">
    @forelse($sortedLedger as $event)
                    @if($event->related_type === 'bf')
                        {{-- Balance B/F Row --}}
                        <div class="row align-items-center border-bottom py-2 d-none d-md-flex" style="background:#f0f0f0;">
                            <div class="col-md-2 text-secondary fw-semibold fst-italic">
                                {{ \Carbon\Carbon::parse($event->date)->format('d/m/Y') }}
                            </div>
                            <div class="col-md-3">
                                <span class="fw-bold text-secondary fst-italic">Balance B/F</span>
                            </div>
                            <div class="col-md-2 text-end text-danger fw-bold">
                                {{ $event->debit > 0 ? number_format($event->debit, 2) : '-' }}
                            </div>
                            <div class="col-md-2 text-end text-success fw-bold">
                                {{ $event->credit > 0 ? number_format($event->credit, 2) : '-' }}
                            </div>
                            <div class="col-md-2 text-end fw-bold {{ $event->due_till_date >= 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format(abs($event->due_till_date), 2) }}
                                {{ $event->due_till_date >= 0 ? 'Due' : 'Credit' }}
                            </div>
                            <div class="col-md-1 text-center">—</div>
                        </div>
                    @else
                    <div class="row align-items-center border-bottom py-2 d-none d-md-flex">
                        <!-- Desktop row -->
                        <div class="col-md-2 text-primary fw-semibold">
                            {{ \Carbon\Carbon::parse($event->date)->format('d/m/Y') }}
                        </div>
                        <div class="col-md-3">
                            @if ($event->related_type == 'order')
                                <a href="{{ route('orders.show', $event->related_id) }}"
                                    class="fw-semibold text-dark text-decoration-none">
                                    {{ $event->description }}
                                </a>
                            @else
                                <span class="fw-semibold text-dark">{{ $event->description }}</span>
                            @endif
                        </div>
                        <div class="col-md-2 text-end text-danger fw-bold">
                            {{ $event->debit > 0 ? number_format($event->debit, 2) : '-' }}
                        </div>
                        <div class="col-md-2 text-end text-success fw-bold">
                            {{ $event->credit > 0 ? number_format($event->credit, 2) : '-' }}
                        </div>
                        <div
                            class="col-md-2 text-end fw-bold {{ $event->due_till_date >= 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format(abs($event->due_till_date), 2) }}
                            {{ $event->due_till_date >= 0 ? 'Due' : 'Credit' }}
                        </div>
                        <div class="col-md-1 text-center">
                            @if ($event->related_type == 'order')
                                <a href="{{ route('orders.edit', $event->related_id) }}" class="btn btn-sm btn-outline-primary" title="Edit Order">
                                    <i class="fa fa-edit"></i>
                                </a>
                            @elseif($event->related_type == 'transaction')
                                <a href="{{ route('transactions.edit', $event->related_id) }}" class="btn btn-sm btn-outline-primary" title="Edit Transaction">
                                    <i class="fa fa-edit"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                    @endif

                    {{-- Mobile Card --}}
                    @if($event->related_type === 'bf')
                        <div class="card mb-3 shadow-sm d-md-none" style="background:#f0f0f0;">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between">
                                    <span class="text-secondary fw-semibold fst-italic small">{{ \Carbon\Carbon::parse($event->date)->format('d/m/Y') }}</span>
                                    <span class="fw-bold fst-italic text-secondary">Balance B/F</span>
                                </div>
                                <div class="row text-center mt-2">
                                    <div class="col-4">
                                        <span class="text-muted small">Debit</span><br>
                                        <span class="fw-bold text-danger">{{ $event->debit > 0 ? number_format($event->debit,2) : '-' }}</span>
                                    </div>
                                    <div class="col-4">
                                        <span class="text-muted small">Credit</span><br>
                                        <span class="fw-bold text-success">{{ $event->credit > 0 ? number_format($event->credit,2) : '-' }}</span>
                                    </div>
                                    <div class="col-4">
                                        <span class="text-muted small">Balance</span><br>
                                        <span class="fw-bold {{ $event->due_till_date >= 0 ? 'text-danger' : 'text-success' }}">
                                            {{ number_format(abs($event->due_till_date),2) }}
                                            {{ $event->due_till_date >= 0 ? 'Due' : 'Credit' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="card mb-3 shadow-sm d-md-none">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="fw-semibold text-primary">
                                        {{ \Carbon\Carbon::parse($event->date)->format('d/m/Y') }}
                                    </div>
                                    <div>
                                        @if ($event->related_type == 'order')
                                            <a href="{{ route('orders.edit', $event->related_id) }}" class="btn btn-sm btn-outline-primary" title="Edit Order">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                        @elseif($event->related_type == 'transaction')
                                            <a href="{{ route('transactions.edit', $event->related_id) }}" class="btn btn-sm btn-outline-primary" title="Edit Transaction">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="fw-semibold text-dark">
                                    @if ($event->related_type == 'order')
                                        <a href="{{ route('orders.show', $event->related_id) }}"
                                            class="fw-semibold text-dark text-decoration-none">
                                            {{ $event->description }}
                                        </a>
                                    @else
                                        {{ $event->description }}
                                    @endif
                                </div>
                                <div class="row text-center mt-3">
                                    <div class="col-12 col-sm-4 mb-2">
                                        <span class="text-muted small">Debit</span><br>
                                        <span class="fw-bold text-danger">
                                            {{ $event->debit > 0 ? number_format($event->debit, 2) : '-' }}
                                        </span>
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2">
                                        <span class="text-muted small">Credit</span><br>
                                        <span class="fw-bold text-success">
                                            {{ $event->credit > 0 ? number_format($event->credit, 2) : '-' }}
                                        </span>
                                    </div>
                                    <div class="col-12 col-sm-4 mb-2">
                                        <span class="text-muted small">Balance</span><br>
                                        <span class="fw-bold {{ $event->due_till_date >= 0 ? 'text-danger' : 'text-success' }}">
                                            {{ number_format(abs($event->due_till_date), 2) }}
                                            {{ $event->due_till_date >= 0 ? 'Due' : 'Credit' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="alert alert-info text-center">No ledger entries found.</div>
                @endforelse
            </div>




            <!-- Responsive Cards for Totals -->
            
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-6 g-3 mt-2">
                @unless(in_array(auth()->user()->role, ['staff', 'tailor', 'artisan']))
                <div class="col">
                    <div class="card shadow-sm h-100 bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Billed</h5>
                            <p class="card-text fs-4">{{ number_format($totals['billed'], 2) }}</p>
                        </div>
                    </div>
                </div>
                

                <div class="col">
                    <div class="card shadow-sm h-100 bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total Received</h5>
                            <p class="card-text fs-4">{{ number_format($totals['received'], 2) }}</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card shadow-sm h-100 bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Design Charge</h5>
                            <p class="card-text fs-4">{{ number_format($totals['design_charge'], 2) }}</p>
                        </div>
                    </div>
                </div>
                

                <div class="col">
                    <div class="card shadow-sm h-100 bg-warning text-dark">
                        <div class="card-body">
                            <h5 class="card-title">Total Discount</h5>
                            <p class="card-text fs-4">{{ number_format($totals['discount'], 2) }}</p>
                        </div>
                    </div>
                </div>
                @endunless
                <div class="col">
                    <div class="card shadow-sm h-100 bg-danger text-white">
                        <div class="card-body">
                            @if(in_array(auth()->user()->role, ['staff', 'tailor', 'artisan']))
                            <h5 class="card-title"> </h5>
                            <h5 class="card-title">Paid Amount</h5>
                            @else
                            <h5 class="card-title">Total Due</h5>
                            <h5 class="card-title">Refunds Issued</h5>
                            @endif
                            <p class="card-text fs-4">{{ number_format($totals['refunds'], 2) }}</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card shadow-sm h-100 bg-secondary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Staff Advances</h5>
                            <p class="card-text fs-4">{{ number_format($totals['staff_advances'], 2) }}</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card shadow-sm h-100 bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Salary Accured</h5>
                            <p class="card-text fs-4">{{ number_format($totals['staff_repayments'], 2) }}</p>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div
                        class="card shadow-sm h-100 {{ $totals['final_due'] > 0 ? 'bg-danger' : 'bg-primary' }} text-white">
                        <div class="card-body">
                            <h5 class="card-title">Final Due</h5>
                            <p class="card-text fs-4">{{ number_format($totals['final_due'], 2) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
