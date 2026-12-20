@extends('layouts.main')

@section('title', 'Customer Details Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Customer Details Report</h2>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i> Back to Reports
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form action="{{ route('reports.customer_details') }}" method="GET" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="fa-solid fa-search text-muted"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" 
                               placeholder="Search by name or phone..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                @if(request('search'))
                    <div class="col-md-2">
                        <a href="{{ route('reports.customer_details') }}" class="btn btn-outline-secondary w-100">Clear</a>
                    </div>
                @endif
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Customer Name</th>
                            <th>Phone</th>
                            <th class="text-end">Total Billed</th>
                            <th class="text-end">Total Received</th>
                            <th class="text-end pe-4">Balance</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $user)
                            <tr>
                                <td class="ps-4 fw-medium">{{ $user->name }}</td>
                                <td>{{ $user->phone }}</td>
                                <td class="text-end">{{ number_format($user->total_billed, 2) }}</td>
                                <td class="text-end text-success">{{ number_format($user->total_received, 2) }}</td>
                                <td class="text-end pe-4 fw-bold {{ $user->balance > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($user->balance, 2) }}
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('users.ledger', $user->id) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fa-solid fa-book me-1"></i> Ledger
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-users-slash fs-1 mb-3 d-block"></i>
                                    No customer records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white py-3">
            {{ $customers->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection
