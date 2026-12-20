@extends('layouts.main')

@section('title', 'Balance Sheet')

@section('report_title', 'Balance Sheet')
@section('report_subtitle', 'As of ' . \Carbon\Carbon::parse($asOfDate)->format('d-M-Y'))

@section('content')
<div class="container-fluid">
    @include('layouts.partials.report-print-header')

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h2 class="fw-bold mb-0">Balance Sheet</h2>
            <p class="text-muted">As of {{ \Carbon\Carbon::parse($asOfDate)->format('d-M-Y') }}</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="fas fa-print me-1"></i> Print
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-1"></i> Back to Reports
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('reports.balance_sheet') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label class="form-label fw-bold">As of Date</label>
                    <input type="date" name="as_of_date" class="form-control" value="{{ $asOfDate }}">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-sync me-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4 print-row">
        {{-- Assets Side --}}
        <div class="col-md-6 print-col-6">
            <div class="card border-0 shadow-sm h-100 print-border-0">
                <div class="card-header bg-success text-white py-3 print-bg-success">
                    <h5 class="mb-0 fw-bold">ASSETS</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered-print mb-0">
                        <tbody>
                            @php $totalAssets = 0; @endphp
                            @foreach($assets as $item)
                                @php $totalAssets += $item->balance; @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        <div class="text-muted small">{{ $item->code }}</div>
                                    </td>
                                    <td class="text-end pe-4 fw-bold">
                                        {{ number_format($item->balance, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-light py-3 print-bg-light">
                    <div class="d-flex justify-content-between align-items-center px-2">
                        <h5 class="mb-0 fw-bold">Total Assets</h5>
                        <h5 class="mb-0 fw-bold text-success">{{ number_format($totalAssets, 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>

        {{-- Liabilities & Equity Side --}}
        <div class="col-md-6 print-col-6">
            <div class="card border-0 shadow-sm h-100 print-border-0">
                <div class="card-header bg-danger text-white py-3 print-bg-danger">
                    <h5 class="mb-0 fw-bold">LIABILITIES & EQUITY</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered-print mb-0">
                        <thead class="bg-light print-bg-light">
                            <tr>
                                <th colspan="2" class="ps-4 py-2 small text-uppercase text-muted">Liabilities</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $totalLiabilities = 0; @endphp
                            @foreach($liabilities as $item)
                                @php $totalLiabilities += $item->balance; @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        <div class="text-muted small">{{ $item->code }}</div>
                                    </td>
                                    <td class="text-end pe-4 fw-bold">
                                        {{ number_format($item->balance, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <thead class="bg-light print-bg-light">
                            <tr>
                                <th colspan="2" class="ps-4 py-2 small text-uppercase text-muted">Equity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $totalEquity = 0; @endphp
                            @foreach($equity as $item)
                                @php $totalEquity += $item->balance; @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold">{{ $item->name }}</div>
                                        <div class="text-muted small">{{ $item->code }}</div>
                                    </td>
                                    <td class="text-end pe-4 fw-bold">
                                        {{ number_format($item->balance, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-light py-3 print-bg-light">
                    <div class="d-flex justify-content-between align-items-center px-2">
                        <h5 class="mb-0 fw-bold">Total Liab. & Equity</h5>
                        <h5 class="mb-0 fw-bold text-danger">{{ number_format($totalLiabilities + $totalEquity, 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Verification Alert --}}
    @if(abs($totalAssets - ($totalLiabilities + $totalEquity)) > 0.01)
        <div class="alert alert-danger mt-4 border-0 shadow-sm no-print">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Warning:</strong> The Balance Sheet is not balanced. Difference: {{ number_format(abs($totalAssets - ($totalLiabilities + $totalEquity)), 2) }}
        </div>
    @else
        <div class="alert alert-success mt-4 border-0 shadow-sm no-print">
            <i class="fas fa-check-circle me-2)</i>
            The Balance Sheet is perfectly balanced.
        </div>
    @endif
</div>

<style>
    @media print {
        .print-row {
            display: flex !important;
            flex-wrap: nowrap !important;
        }
        .print-col-6 {
            width: 50% !important;
            flex: 0 0 50% !important;
        }
        .table-bordered-print {
            border-collapse: collapse !important;
            width: 100% !important;
        }
        .table-bordered-print th, .table-bordered-print td {
            border: 1px solid #dee2e6 !important;
            padding: 8px !important;
        }
        .print-bg-success { background-color: #198754 !important; color: white !important; -webkit-print-color-adjust: exact; }
        .print-bg-danger { background-color: #dc3545 !important; color: white !important; -webkit-print-color-adjust: exact; }
        .print-bg-light { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
    }
</style>
@endsection
