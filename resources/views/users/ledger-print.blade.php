@extends('layouts.main')

@section('title', 'Ledger for ' . $user->name)

@section('content')   
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        h1, h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        h2 {
            margin-top: 30px;
            border-bottom: 2px solid #eee;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f9f9f9;
        }
        tr:nth-child(even) {
            background-color: #fdfdfd;
        }
        .text-end {
            text-align: right;
        }
        .text-danger {
            color: #dc3545;
        }
        .text-success {
            color: #198754;
        }
        .fw-bold {
            font-weight: 600;
        }

        /* Totals Table */
        .totals-table {
            width: 50%;
            margin-top: 20px;
            margin-left: auto;
            font-size: 16px;
        }
        .totals-table td {
            border: 1px solid #ddd;
            padding: 10px;
        }
        .totals-table .label {
            font-weight: 600;
        }
        .totals-table .value {
            text-align: right;
        }
        .final-due {
            background-color: #f1f1f1;
            font-size: 18px;
        }
        
        @media print {
            .navbar, .sidebar, .btn, .dropdown-menu, .modal, .overlay {
                display: none !important;
            }
            .flex-grow-1 {
                margin: 0 !important;
                padding: 0 !important;
            }
            body {
                margin: 0;
                padding: 0;
                font-size: 12px;
                background: none !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            @page {
                size: A5 portrait;
                margin: .25in;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                background: none !important;
            }
            h1, h2 {
                font-size: 18px;
            }
            table {
                font-size: 11px;
            }
            .totals-table {
                font-size: 14px;
                width: 60%;
            }
            .final-due {
                font-size: 16px;
            }
        }
    </style>

<body onload="window.print()">
    @php
        $activeCompany = auth()->user()->company;
        $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
    @endphp

    <div class="header-container mb-4">
        <div class="row align-items-center">
            <div class="col-4">
                <img src="{{ $systemLogo }}" alt="Logo" style="max-height: 80px;" class="img-fluid">
            </div>
            <div class="col-8 text-end">
                <h3 class="fw-bold mb-1">{{ $activeCompany->name }}</h3>
                <p class="mb-0 small">
                    {!! nl2br(e($activeCompany->address)) !!}<br>
                    @if($activeCompany->phone) Phone: {{ $activeCompany->phone }}<br> @endif
                    @if($activeCompany->email) Email: {{ $activeCompany->email }}<br> @endif
                    @if($activeCompany->website) Website: {{ $activeCompany->website }} @endif
                </p>
            </div>
        </div>
    </div>

    <hr>

    <div class="text-center mb-4">
        <h4 class="fw-bold">Ledger for {{ $user->name }}</h4>
        <p class="text-muted small">Generated on {{ now()->format('d M Y H:i') }}</p>
    </div>

    {{-- <h2>Ledger Details</h2> --}}
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Credit</th>
                <th class="text-end">Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sortedLedger as $event)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($event->date)->format('d-M-Y') }}</td>
                    <td>{{ $event->description }}</td>
                    <td class="text-end text-danger fw-bold">
                        {{ $event->debit > 0 ? number_format($event->debit, 2) : '-' }}
                    </td>
                    <td class="text-end text-success fw-bold">
                        {{ $event->credit > 0 ? number_format($event->credit, 2) : '-' }}
                    </td>
                    <td class="text-end fw-bold {{ $event->due_till_date >= 0 ? 'text-danger' : 'text-success' }}">
                        {{ number_format(abs($event->due_till_date), 2) }}
                        {{ $event->due_till_date >= 0 ? 'Due' : 'Credit' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center;">No ledger entries found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- <h2>Summary</h2> --}}
    {{-- <table class="totals-table">
        <tbody>
            <tr>
                <td class="label">Total Billed</td>
                <td class="value">{{ number_format($totals['billed'], 2) }}</td>
            </tr>
            <tr>
                <td class="label">Total Received</td>
                <td class="value text-success">{{ number_format($totals['received'], 2) }}</td>
            </tr>
            <tr>
                <td class="label">Design Charge</td>
                <td class="value">{{ number_format($totals['design_charge'], 2) }}</td>
            </tr>
            <tr>
                <td class="label">Total Discount</td>
                <td class="value">{{ number_format($totals['discount'], 2) }}</td>
            </tr>
            <tr>
                <td class="label">Refunds Issued</td>
                <td class="value text-danger">{{ number_format($totals['refunds'], 2) }}</td>
            </tr>
            @if(auth()->user()->role == 'staff')
            <tr>
                <td class="label">Staff Advances</td>
                <td class="value text-danger">{{ number_format($totals['staff_advances'], 2) }}</td>
            </tr>
            <tr>
                <td class="label">Staff Repayments</td>
                <td class="value text-success">{{ number_format($totals['staff_repayments'], 2) }}</td>
            </tr>
            @endif
            <tr class="final-due fw-bold">
                <td class="label">Final Due</td>
                <td class="value {{ $totals['final_due'] > 0 ? 'text-danger' : 'text-success' }}">
                    {{ number_format($totals['final_due'], 2) }}
                </td>
            </tr>
        </tbody>
    </table> --}}

@endsection

