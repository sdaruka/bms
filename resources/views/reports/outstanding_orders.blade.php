@extends('layouts.main')

@section('title', 'Outstanding Orders Report')

@section('report_title', 'Outstanding Orders')
@section('report_subtitle', 'As of ' . now()->format('d-M-Y'))

@section('content')
<div class="container-fluid">
    @include('layouts.partials.report-print-header')

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2 class="fw-bold">Outstanding Orders</h2>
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
            <form action="{{ route('reports.outstanding_orders') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('reports.outstanding_orders') }}" class="btn btn-outline-secondary w-100">Reset</a>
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
                            <th class="ps-4">Order #</th>
                            <th>Customer</th>
                            <th>Order Date</th>
                            <th>Delivery Date</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td class="ps-4 fw-bold">#{{ $order->order_number }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $order->user->name ?? 'N/A' }}</div>
                                    <div class="small text-muted">{{ $order->user->phone ?? 'N/A' }}</div>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($order->order_date)->format('d/m/Y') }}</td>
                                <td>
                                    @if($order->delivery_date)
                                        <span class="{{ \Carbon\Carbon::parse($order->delivery_date)->isPast() ? 'text-danger fw-bold' : '' }}">
                                            {{ \Carbon\Carbon::parse($order->delivery_date)->format('d/m/Y') }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge border bg-{{ $order->status === 'Pending' ? 'warning' : ($order->status === 'In Progress' ? 'info' : 'primary') }}">
                                        {{ $order->status }}
                                    </span>
                                </td>
                                <td class="text-end pe-4 fw-bold">₹{{ number_format($order->total_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No outstanding orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($orders->hasPages())
            <div class="card-footer bg-white border-0 no-print">
                {{ $orders->links() }}
            </div>
        @endif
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
        .badge {
            border: 1px solid #ccc !important;
            color: black !important;
            background: transparent !important;
        }
    }
</style>
@endsection
