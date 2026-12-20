@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Ledger: {{ $account->name }}</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">Account Ledger</h1>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form action="{{ route('financial.ledger', $account) }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Contact (Customer/Staff)</label>
                    <select name="contact_id" class="form-control form-control-sm select2">
                        <option value="">All Contacts</option>
                        <optgroup label="Customers">
                            @foreach($customers as $customer)
                                <option value="Customer:{{ $customer->id }}" {{ request('contact_id') == "Customer:$customer->id" ? 'selected' : '' }}>{{ $customer->name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Users (Staff)">
                            @foreach($users as $user)
                                <option value="User:{{ $user->id }}" {{ request('contact_id') == "User:$user->id" ? 'selected' : '' }}>{{ $user->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Search Description/Ref</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="{{ route('financial.ledger', $account) }}" class="btn btn-outline-secondary btn-sm w-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow mb-4 border-left-primary">
        <div class="card-header py-3 d-flex justify-content-between align-items-center bg-primary text-white">
            <h6 class="m-0 font-weight-bold">{{ $account->name }} ({{ ucfirst($account->type) }})</h6>
            <div class="h5 mb-0 font-weight-bold">
                Current Balance: {{ number_format($account->balance, 2) }}
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Contact</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Balance</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $runningBalance = 0;
                            // Note: Running balance only makes sense if we have the full history or an opening balance.
                            // For simplicity, we'll calculate it based on the current page items.
                        @endphp
                        @forelse($items as $item)
                            @php
                                if (in_array($account->type, ['asset', 'expense'])) {
                                    $runningBalance += ($item->debit - $item->credit);
                                } else {
                                    $runningBalance += ($item->credit - $item->debit);
                                }
                            @endphp
                            <tr>
                                <td>{{ $item->journalEntry->date->format('d/m/Y') }}</td>
                                <td>
                                    <strong>{{ $item->journalEntry->description }}</strong>
                                    @if($item->journalEntry->reference_number)
                                        <br><small class="text-muted">Ref: {{ $item->journalEntry->reference_number }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($item->contactable)
                                        <span class="badge bg-light text-dark border">
                                            <i class="fas fa-user-tag me-1"></i>{{ $item->contactable->name }}
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-end text-primary">
                                    {{ $item->debit > 0 ? number_format($item->debit, 2) : '-' }}
                                </td>
                                <td class="text-end text-danger">
                                    {{ $item->credit > 0 ? number_format($item->credit, 2) : '-' }}
                                </td>
                                <td class="text-end fw-bold">
                                    {{ number_format($runningBalance, 2) }}
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="{{ route('financial.journal_entries.edit', $item->journal_entry_id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('financial.journal_entries.destroy', $item->journal_entry_id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this entry? This will affect account balances.')" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No transactions found for this account.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $items->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
<style>
    .border-left-primary {
        border-left: 0.25rem solid var(--primary-gold) !important;
    }
</style>
@endsection
