@extends('layouts.main')

@section('title', 'Profit & Loss (P&L) Report')

@section('report_title', 'Profit & Loss (P&L)')
@section('report_subtitle', 'Period: ' . \Carbon\Carbon::parse($startDate)->format('d-M-Y') . ' to ' . \Carbon\Carbon::parse($endDate)->format('d-M-Y'))

@section('content')
<div class="container-fluid">
    @include('layouts.partials.report-print-header')

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2 class="fw-bold">Profit & Loss Statement</h2>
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
            <form action="{{ route('reports.profit_loss') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Generate</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('reports.profit_loss') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4 print-row">
        {{-- Summary Cards --}}
        <div class="col-md-4 print-col-4">
            <div class="card border-0 shadow-sm bg-success text-white print-bg-success">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Total Revenue</h6>
                            <h3 class="fw-bold mb-0">₹{{ number_format($totalSales + $otherIncome, 2) }}</h3>
                        </div>
                        <i class="fa-solid fa-arrow-trend-up fs-1 opacity-25 no-print"></i>
                    </div>
                    <div class="mt-3 small">
                        <span>Sales: ₹{{ number_format($totalSales, 2) }}</span>
                        <span class="ms-2">Other: ₹{{ number_format($otherIncome, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 print-col-4">
            <div class="card border-0 shadow-sm bg-danger text-white print-bg-danger">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Total Expenses</h6>
                            <h3 class="fw-bold mb-0">₹{{ number_format($totalExpenses, 2) }}</h3>
                        </div>
                        <i class="fa-solid fa-arrow-trend-down fs-1 opacity-25 no-print"></i>
                    </div>
                    <div class="mt-3 small">
                        <span>Operating costs and salaries</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 print-col-4">
            <div class="card border-0 shadow-sm {{ $netProfit >= 0 ? 'bg-primary print-bg-primary' : 'bg-dark print-bg-dark' }} text-white">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1 opacity-75">Net Profit/Loss</h6>
                            <h3 class="fw-bold mb-0">₹{{ number_format($netProfit, 2) }}</h3>
                        </div>
                        <i class="fa-solid fa-scale-balanced fs-1 opacity-25 no-print"></i>
                    </div>
                    <div class="mt-3 small">
                        <span>For the selected period</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm print-border-0">
                <div class="card-header bg-white py-3 print-bg-light">
                    <h5 class="fw-bold mb-0">Detailed Breakdown</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered-print mb-0">
                            <tbody>
                                <tr class="table-light print-bg-light">
                                    <th colspan="2">Income</th>
                                </tr>
                                <tr>
                                    <td>Gross Sales (Total Billed)</td>
                                    <td class="text-end text-success fw-bold">₹{{ number_format($totalGrossSales, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Sales Discounts</td>
                                    <td class="text-end text-warning fw-bold">-₹{{ number_format($totalDiscounts, 2) }}</td>
                                </tr>
                                <tr class="border-top border-2">
                                    <td>Net Sales Revenue</td>
                                    <td class="text-end text-success fw-bold">₹{{ number_format($totalSales, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Other Operating Income</td>
                                    <td class="text-end text-success fw-bold">₹{{ number_format($otherIncome, 2) }}</td>
                                </tr>
                                <tr class="table-light print-bg-light">
                                    <th colspan="2">Expenses</th>
                                </tr>
                                <tr>
                                    <td>Operating Expenses & Salaries</td>
                                    <td class="text-end text-danger fw-bold">₹{{ number_format($totalExpenses, 2) }}</td>
                                </tr>
                                <tr class="table-primary fw-bold print-bg-primary-light">
                                    <td>NET PROFIT / LOSS</td>
                                    <td class="text-end {{ $netProfit >= 0 ? 'text-primary' : 'text-danger' }}">
                                        ₹{{ number_format($netProfit, 2) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        .print-row {
            display: flex !important;
            flex-wrap: nowrap !important;
            gap: 10px !important;
        }
        .print-col-4 {
            width: 33.33% !important;
            flex: 0 0 33.33% !important;
        }
        .table-bordered-print {
            border-collapse: collapse !important;
            width: 100% !important;
        }
        .table-bordered-print th, .table-bordered-print td {
            border: 1px solid #dee2e6 !important;
            padding: 12px !important;
        }
        .print-bg-success { background-color: #198754 !important; color: white !important; -webkit-print-color-adjust: exact; }
        .print-bg-danger { background-color: #dc3545 !important; color: white !important; -webkit-print-color-adjust: exact; }
        .print-bg-primary { background-color: #0d6efd !important; color: white !important; -webkit-print-color-adjust: exact; }
        .print-bg-dark { background-color: #212529 !important; color: white !important; -webkit-print-color-adjust: exact; }
        .print-bg-light { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
        .print-bg-primary-light { background-color: #cfe2ff !important; -webkit-print-color-adjust: exact; }
    }
</style>
@endsection
