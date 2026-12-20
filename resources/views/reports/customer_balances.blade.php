@extends('layouts.main')

@section('title', 'Customer Balances Report')

@section('report_title', 'Customer Outstanding Balances')
@section('report_subtitle', 'As of ' . now()->format('d-M-Y'))

@section('content')
<div class="container-fluid">
    @include('layouts.partials.report-print-header')

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2 class="fw-bold">Customer Outstanding Balances</h2>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-primary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Reports
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('reports.customer_balances') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Search Customer</label>
                    <input type="text" name="search" class="form-control" placeholder="Name or Phone..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('reports.customer_balances') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm print-border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered-print align-middle mb-0">
                    <thead class="bg-light print-bg-light">
                        <tr>
                            <th class="ps-4">Customer Name</th>
                            <th>Phone</th>
                            <th class="text-end">Total Billed</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Total Paid</th>
                            <th class="text-end pe-4">Balance Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $customer)
                            <tr>
                                <td class="ps-4 fw-bold">
                                    <a href="{{ route('users.ledger', $customer->id) }}" class="text-decoration-none text-dark no-print-link">
                                        {{ $customer->name }}
                                        <i class="fa-solid fa-external-link small ms-1 text-muted no-print"></i>
                                    </a>
                                </td>
                                <td>{{ $customer->phone }}</td>
                                <td class="text-end">₹{{ number_format($customer->total_billed, 2) }}</td>
                                <td class="text-end text-warning">₹{{ number_format($customer->total_discount, 2) }}</td>
                                <td class="text-end text-success">₹{{ number_format($customer->total_received, 2) }}</td>
                                <td class="text-end pe-4 fw-bold text-danger">₹{{ number_format($customer->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No customers with outstanding balances found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($customers->isNotEmpty())
                        <tfoot class="bg-light fw-bold print-bg-light">
                            <tr>
                                <td colspan="2" class="ps-4">TOTAL</td>
                                <td class="text-end">₹{{ number_format($customers->sum('total_billed'), 2) }}</td>
                                <td class="text-end text-warning">₹{{ number_format($customers->sum('total_discount'), 2) }}</td>
                                <td class="text-end text-success">₹{{ number_format($customers->sum('total_received'), 2) }}</td>
                                <td class="text-end pe-4 text-danger">₹{{ number_format($customers->sum('balance'), 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        .table-bordered-print {
            border-collapse: collapse !important;
            width: 100% !important;
        }
        .table-bordered-print th, .table-bordered-print td {
            border: 1px solid #dee2e6 !important;
            padding: 8px !important;
        }
        .print-bg-light { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
        .no-print-link i { display: none !important; }
    }
</style>
@endsection
