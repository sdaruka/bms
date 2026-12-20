@extends('layouts.main')

@section('title', 'Pay Slip')

@section('content')    
<style>
        @page {
            size: A5 landscape;
            margin: 12mm;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 9pt;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .payslip-container {
            width: 100%;
            max-width: 196mm;
            margin: auto;
            border: 1px solid #ddd;
            padding: 18px;
            box-sizing: border-box;
        }
        .header {
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 3px solid #4361ee;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header-logo {
            flex-shrink: 0;
        }
        .logo-img {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border-radius: 6px;
            background: #fff;
            padding: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header-details {
            flex: 1;
        }
        .company-name {
            font-size: 17pt;
            font-weight: bold;
            color: #4361ee;
            text-transform: uppercase;
            margin: 0;
        }
        .company-sub {
            font-size: 8pt;
            color: #666;
            margin: 2px 0;
        }
        .payslip-title {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 2px;
            margin-top: 6px;
            color: #333;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
            margin-bottom: 16px;
        }
        .info-box p {
            margin: 3px 0;
            font-size: 8.5pt;
        }
        .info-label {
            font-weight: bold;
            color: #666;
            width: 95px;
            display: inline-block;
        }
        .info-value {
            font-weight: 600;
        }
        .section-title {
            font-size: 9pt;
            font-weight: bold;
            color: #4361ee;
            border-bottom: 1px solid #4361ee;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
        }
        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }
        .salary-table th {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            text-align: left;
            padding: 6px 8px;
        }
        .salary-table td {
            border: 1px solid #dee2e6;
            padding: 6px 8px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-row {
            font-weight: bold;
            background-color: #eef4ff;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8pt;
        }
        .attendance-table th {
            background-color: #f1f3f5;
            border: 1px solid #dee2e6;
            text-align: center;
            padding: 5px 6px;
        }
        .attendance-table td {
            border: 1px solid #dee2e6;
            padding: 5px 6px;
            text-align: center;
        }
        .attendance-table td.status-present { background-color: #d1e7dd; }
        .attendance-table td.status-absent { background-color: #f8d7da; }
        .attendance-table td.status-half_day { background-color: #fff3cd; }
        .attendance-table td.status-weekend { background-color: #e2e3e5; font-weight: bold; }
        .footer {
            margin-top: 24px;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #333;
            padding-top: 8px;
        }
        .signature-box {
            width: 150px;
            text-align: center;
            font-size: 8pt;
        }
        .signature-line {
            border-top: 1px solid #333;
            padding-top: 4px;
            margin-top: 28px;
        }
        .no-print {
            text-align: center;
            margin-bottom: 12px;
        }
        button.print-btn {
            background: #4361ee;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 9pt;
        }
        button.print-btn.secondary {
            background: #6c757d;
        }
        .ot-badge {
            display: inline-block;
            background: #fff3cd;
            color: #856404;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7.5pt;
            font-weight: bold;
            margin-left: 6px;
        }
        @media print {
            .no-print { display: none !important; }
            .payslip-container { border: none !important; box-shadow: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print text-center">
        <button class="print-btn" onclick="window.print()"><i class="fas fa-print me-1"></i> Print Payslip</button>
        <button class="print-btn secondary" onclick="window.close()"><i class="fas fa-times me-1"></i> Close</button>
    </div>
@php
        
        $activeCompany = auth()->user()->company;
        $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
    @endphp
    <div class="payslip-container">
        <div class="header">
    <div class="header-logo">
        <img src="{{ $systemLogo }}" alt="{{ $activeCompany->name ?? 'Company' }} Logo" class="logo-img" onerror="this.src='{{ asset('images/logo.png') }}'; this.style.display='none';">
    </div>
    <div class="header-details">
        <p class="company-name">{{ $activeCompany->name ?? 'Company Name' }}</p>
        @if($activeCompany->address)<p class="company-sub">{{ $activeCompany->address }}</p>@endif
        <div class="payslip-title">PAYSLIP</div>
        <div style="font-size: 9pt; color: #666; margin-top: 4px;">
            {{ \Carbon\Carbon::parse($month)->format('F Y') }}
        </div>
    </div>
</div>

        <div class="info-grid">
            <div class="info-box">
                <p><span class="info-label">Employee Name:</span> <span class="info-value">{{ $user->name }}</span></p>
                <p><span class="info-label">Role:</span> <span class="info-value">{{ ucfirst($user->role) }}</span></p>
                <p><span class="info-label">Phone:</span> <span class="info-value">{{ $user->phone ?? '-' }}</span></p>
            </div>
            <div class="info-box">
                <p><span class="info-label">Ref No:</span> <span class="info-value">#{{ $payment->transaction_id }}</span></p>
                <p><span class="info-label">Payment Date:</span> <span class="info-value">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</span></p>
                <p><span class="info-label">Status:</span> <span class="info-value">{{ strtoupper($payment->status) }}</span></p>
            </div>
            <div class="info-box">
                <p><span class="info-label">Month:</span> <span class="info-value">{{ \Carbon\Carbon::parse($month)->format('F Y') }}</span></p>
                <p><span class="info-label">Days in Month:</span> <span class="info-value">{{ $daysInMonth }}</span></p>
                <p><span class="info-label">OT Multiplier:</span> <span class="info-value">{{ $otMultiplier }}x</span></p>
            </div>
        </div>

        {{-- Attendance Summary --}}
        <div class="section-title">Attendance Summary</div>
        <table class="salary-table">
            <thead>
                <tr>
                    <th style="width: 33%;">Present Days</th>
                    <th style="width: 33%;">Absent Days</th>
                    <th style="width: 33%;">Half Days</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">{{ $presentCount }}</td>
                    <td class="text-center">{{ $absentCount }}</td>
                    <td class="text-center">{{ $halfDayCount }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Overtime Summary --}}
        <div class="section-title">Overtime Summary</div>
        <table class="salary-table">
            <thead>
                <tr>
                    <th style="width: 34%;">Total OT Minutes</th>
                    <th style="width: 33%;">Weekend/Holiday OT Minutes</th>
                    <th style="width: 33%;">Hourly Rate</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">{{ $totalOtMinutes }} min</td>
                    <td class="text-center">{{ $weekendOtMinutes }} min</td>
                    <td class="text-center">₹{{ number_format($hourlyRate, 2) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Salary Breakdown --}}
        <div class="section-title">Salary Breakdown</div>
        <table class="salary-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Description</th>
                    <th class="text-right" style="width: 25%;">Amount</th>
                    <th class="text-right" style="width: 25%;">Details</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic Salary</td>
                    <td class="text-right">₹{{ number_format($baseSalary, 2) }}</td>
                    <td class="text-right">{{ $salaryType === 'daily' ? 'Daily rate' : 'Monthly' }}</td>
                </tr>
                @if($totalOtMinutes > 0)
                <tr>
                    <td>Overtime ({{ $totalOtMinutes }} min × {{ $otMultiplier }}x)</td>
                    <td class="text-right">+₹{{ number_format($otPay, 2) }}</td>
                    <td class="text-right">{{ $weekendOtMinutes }} min on weekoff/holiday</td>
                </tr>
                @endif
                @if($bonuses > 0)
                <tr>
                    <td>Bonuses / Allowances</td>
                    <td class="text-right">+₹{{ number_format($bonuses, 2) }}</td>
                    <td class="text-right"></td>
                </tr>
                @endif
                @if($deductions > 0)
                <tr>
                    <td>Deductions</td>
                    <td class="text-right">-₹{{ number_format($deductions, 2) }}</td>
                    <td class="text-right"></td>
                </tr>
                @endif
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td>NET PAY</td>
                    <td class="text-right">₹{{ number_format($payment->amount, 2) }}</td>
                    <td class="text-right"></td>
                </tr>
            </tfoot>
        </table>

        {{-- Daily Attendance Detail --}}
        @if($attendances->count() > 0)
        <div class="section-title">Daily Attendance Detail</div>
        <table class="attendance-table">
            <thead>
                <tr>
                    <th style="width: 16%;">Date</th>
                    <th style="width: 14%;">Day</th>
                    <th style="width: 12%;">Status</th>
                    <th style="width: 14%;">Check In</th>
                    <th style="width: 14%;">Check Out</th>
                    <th style="width: 14%;">Worked Hrs</th>
                    <th style="width: 16%;">OT Minutes</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendances as $attendance)
                @php
                    $dayName = \Carbon\Carbon::parse($attendance->date)->format('D');
                    $isWeekend = in_array(\Carbon\Carbon::parse($attendance->date)->format('l'), $weekends, true);
                    $isHoliday = in_array($attendance->date, $holidays, true);
                    $otMinutes = (int) ($attendance->overtime_minutes ?? 0);
                    if ($otMinutes === 0 && $attendance->check_in && $attendance->check_out) {
                        $otMinutes = (new App\Services\AttendanceOvertimeCalculator())->calculate(
                            $user,
                            $attendance->date,
                            $attendance->status,
                            $attendance->check_in,
                            $attendance->check_out
                        );
                    }
                    $workedHrs = $attendance->check_in && $attendance->check_out
                        ? number_format((\Carbon\Carbon::parse('2000-01-01 ' . $attendance->check_in)->diffInMinutes(\Carbon\Carbon::parse('2000-01-01 ' . $attendance->check_out)) / 60), 2)
                        : '-';
                @endphp
                <tr class="status-{{ $attendance->status }} {{ $isWeekend || $isHoliday ? 'status-weekend' : '' }}">
                    <td>{{ \Carbon\Carbon::parse($attendance->date)->format('d M Y') }}</td>
                    <td>{{ $dayName }} @if($isWeekend || $isHoliday) <span class="ot-badge">WEEKEND/HOLIDAY</span> @endif</td>
                    <td>{{ strtoupper($attendance->status) }}</td>
                    <td>{{ $attendance->check_in ?? '-' }}</td>
                    <td>{{ $attendance->check_out ?? '-' }}</td>
                    <td>{{ $workedHrs }}</td>
                    <td>{{ $otMinutes }} min</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <div class="footer">
            <div class="signature-box">
                <div class="signature-line">Authorized Signature</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Employee Signature</div>
            </div>
        </div>
    </div>
@endsection