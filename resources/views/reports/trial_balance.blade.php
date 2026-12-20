@extends('layouts.main')

@section('title', 'Trial Balance')

@section('report_title', 'Trial Balance')
@section('report_subtitle', 'As of ' . \Carbon\Carbon::parse($asOfDate)->format('d-M-Y'))

@section('content')
<div class="container-fluid">
    @include('layouts.partials.report-print-header')

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h2 class="fw-bold mb-0">Trial Balance</h2>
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
            <form action="{{ route('reports.trial_balance') }}" method="GET" class="row g-3 align-items-end">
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

    {{-- Report Table --}}
    <div class="card border-0 shadow-sm print-border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered-print mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Account Code</th>
                            <th>Particulars</th>
                            <th class="text-end">Debit Balance</th>
                            <th class="text-end pe-4">Credit Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalDebit = 0;
                            $totalCredit = 0;
                        @endphp
                        @foreach($trialBalance as $item)
                            @php
                                $totalDebit += $item->net_debit;
                                $totalCredit += $item->net_credit;
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted small">{{ $item->code }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $item->name }}</div>
                                    <div class="text-muted small text-uppercase">{{ $item->type }}</div>
                                </td>
                                <td class="text-end fw-semibold">
                                    {{ $item->net_debit > 0 ? number_format($item->net_debit, 2) : '' }}
                                </td>
                                <td class="text-end fw-semibold pe-4">
                                    {{ $item->net_credit > 0 ? number_format($item->net_credit, 2) : '' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light fw-bold border-top-2">
                        <tr>
                            <td colspan="2" class="ps-4 text-end">Grand Total</td>
                            <td class="text-end text-primary">
                                {{ number_format($totalDebit, 2) }}
                            </td>
                            <td class="text-end text-danger pe-4">
                                {{ number_format($totalCredit, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- Verification Alert --}}
    @if(abs($totalDebit - $totalCredit) > 0.01)
        <div class="alert alert-danger mt-4 border-0 shadow-sm no-print">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Warning:</strong> The Trial Balance is not matching. Difference: {{ number_format(abs($totalDebit - $totalCredit), 2) }}
        </div>
    @else
        <div class="alert alert-success mt-4 border-0 shadow-sm no-print">
            <i class="fas fa-check-circle me-2"></i>
            The Trial Balance is perfectly matched.
        </div>
    @endif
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
        tfoot td {
            background-color: #f8f9fa !important;
            -webkit-print-color-adjust: exact;
        }
    }
</style>
@endsection
