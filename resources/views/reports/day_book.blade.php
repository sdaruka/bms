@extends('layouts.main')

@section('title', 'Day Book')

@section('report_title', 'Day Book')
@section('report_subtitle', 'Period: ' . \Carbon\Carbon::parse($startDate)->format('d-M-Y') . ' to ' . \Carbon\Carbon::parse($endDate)->format('d-M-Y'))

@section('content')
<div class="container-fluid">
    @include('layouts.partials.report-print-header')

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h2 class="fw-bold mb-0">Day Book</h2>
            <p class="text-muted">Chronological list of transactions</p>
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
            <form action="{{ route('reports.day_book') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-1"></i> Filter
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
                            <th class="ps-4">Date</th>
                            <th>Particulars</th>
                            <th>Vch Type</th>
                            <th>Vch No.</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end pe-4">Credit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalDebit = 0;
                            $totalCredit = 0;
                        @endphp
                        @forelse($entries as $entry)
                            @php
                                $firstItem = true;
                            @endphp
                            @foreach($entry->items as $item)
                                @php
                                    $totalDebit += $item->debit;
                                    $totalCredit += $item->credit;
                                @endphp
                                <tr class="{{ $firstItem ? 'border-top-thick' : 'border-0' }}">
                                    <td class="ps-4 text-muted small">
                                        @if($firstItem)
                                            {{ $entry->date->format('d-M-Y') }}
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->account->name }}</div>
                                        @if($item->contactable)
                                            <div class="text-muted small">
                                                <i class="fas fa-user-tag me-1"></i> {{ $item->contactable->name }}
                                            </div>
                                        @endif
                                        @if($item->description)
                                            <div class="text-muted small italic">({{ $item->description }})</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($firstItem)
                                            @if(str_starts_with($entry->reference_number, 'RCT-'))
                                                <span class="badge bg-success-subtle text-success border">Receipt</span>
                                            @elseif(str_starts_with($entry->reference_number, 'PMT-'))
                                                <span class="badge bg-warning-subtle text-warning border">Payment</span>
                                            @else
                                                <span class="badge bg-info-subtle text-info border">Journal</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if($firstItem)
                                            <span class="text-muted small">{{ $entry->reference_number }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-primary fw-semibold">
                                        {{ $item->debit > 0 ? number_format($item->debit, 2) : '' }}
                                    </td>
                                    <td class="text-end text-danger fw-semibold pe-4">
                                        {{ $item->credit > 0 ? number_format($item->credit, 2) : '' }}
                                    </td>
                                </tr>
                                @php $firstItem = false; @endphp
                            @endforeach
                            {{-- Entry Narration Row --}}
                            @if($entry->description)
                                <tr class="bg-light bg-opacity-10">
                                    <td colspan="4" class="ps-4 py-1 text-muted small italic">
                                        Narration: {{ $entry->description }}
                                    </td>
                                    <td colspan="2" class="pe-4"></td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    No transactions found for the selected period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-light fw-bold border-top-2">
                        <tr>
                            <td colspan="4" class="ps-4 text-end">Grand Total</td>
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
        .border-top-thick {
            border-top: 2px solid #333 !important;
        }
        .badge {
            border: 1px solid #ccc !important;
            color: black !important;
            background: transparent !important;
        }
    }
</style>
@endsection
