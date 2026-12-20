@extends('layouts.main')

@section('title', 'Attendance Report')

@section('content')
<div class="container-fluid px-2">
    {{-- Filtering & Header --}}
    <div class="card shadow-sm border-0 mb-3 print-hide" style="border-radius: 12px;">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <h5 class="fw-bold mb-0">Attendance Report</h5>
                    <form action="{{ route('reports.attendance') }}" method="GET" class="d-flex align-items-center gap-2" id="monthForm">
                        <input type="month" name="month" class="form-control form-control-sm fw-bold border-0 bg-light"
                               value="{{ $month }}" onchange="this.form.submit()" style="width: 160px;">
                    </form>
                </div>
                <div>
                    <button onclick="window.print()" class="btn btn-primary btn-sm px-3 shadow-sm">
                        <i class="fas fa-print me-1"></i> Print Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Report Grid --}}
    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 text-center align-middle attendance-grid">
                    <thead class="bg-light">
                        <tr>
                            <th class="text-start ps-3 staff-col">Staff Name</th>
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $currentDate = \Carbon\Carbon::parse($month . '-' . str_pad($d, 2, '0', STR_PAD_LEFT));
                                    $isWeekend = in_array($currentDate->format('l'), explode(',', auth()->user()->company->weekends ?? ''));
                                @endphp
                                <th class="day-col {{ $isWeekend ? 'bg-soft-danger text-danger' : '' }}">
                                    <div class="day-name">{{ $currentDate->format('D') }}</div>
                                    <div class="fw-bold">{{ $d }}</div>
                                </th>
                            @endfor
                            <th class="bg-dark text-white summary-col">P</th>
                            <th class="bg-dark text-white summary-col">A</th>
                            <th class="bg-dark text-white summary-col">H</th>
                            <th class="bg-dark text-white ot-summary-col">OT (min)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $parseTime = function ($time) {
                                if (empty($time)) {
                                    return null;
                                }
                                if ($time instanceof \DateTimeInterface) {
                                    return \DateTimeImmutable::createFromInterface($time);
                                }
                                $ts = strtotime((string) $time);
                                return $ts !== false ? (new \DateTimeImmutable())->setTimestamp($ts) : null;
                            };
                        @endphp

                        @foreach($staff as $user)
                            @php
                                $presentCount = $user->attendances->where('status', 'present')->count();
                                $absentCount  = $user->attendances->where('status', 'absent')->count();
                                $halfDayCount = $user->attendances->where('status', 'half_day')->count();
                                $totalOtMinutes = 0;
                            @endphp
                            <tr>
                                <td class="text-start ps-3 fw-bold staff-cell">
                                    {{ $user->name }}
                                </td>

                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                        $dateStr = $month . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
                                        $att = $user->attendances->firstWhere('date', $dateStr);

                                        $statusChar  = '';
                                        $bgColor     = '';
                                        $timeRange   = '';
                                        $otMinutes   = (int) ($att->overtime_minutes ?? 0);
                                        $tooltipText = '';

                                        if ($att) {
                                            $inDt  = $parseTime($att->check_in ?? null);
                                            $outDt = $parseTime($att->check_out ?? null);

                                            $checkInStr  = $inDt ? $inDt->format('H:i') : '';
                                            $checkOutStr = $outDt ? $outDt->format('H:i') : '';

                                            if ($checkInStr && $checkOutStr) {
                                                $timeRange = $checkInStr . '–' . $checkOutStr;
                                            } elseif ($checkInStr || $checkOutStr) {
                                                $timeRange = $checkInStr . $checkOutStr;
                                            }

                                            $totalOtMinutes += $otMinutes;

                                            if ($att->status === 'present') {
                                                $statusChar = 'P';
                                                $bgColor    = '#d1e7dd';
                                            } elseif ($att->status === 'absent') {
                                                $statusChar = 'A';
                                                $bgColor    = '#f8d7da';
                                                $timeRange  = '';
                                                $otMinutes  = 0;
                                            } elseif ($att->status === 'half_day') {
                                                $statusChar = 'H';
                                                $bgColor    = '#fff3cd';
                                            }

                                            $tooltipParts = array_filter([
                                                $statusChar,
                                                $timeRange,
                                                $otMinutes > 0 ? "OT: {$otMinutes}m" : null,
                                            ]);
                                            $tooltipText = implode(' | ', $tooltipParts);
                                        }
                                    @endphp

                                    <td class="att-cell" style="{{ $bgColor ? 'background-color: ' . $bgColor . ';' : '' }}" title="{{ $tooltipText }}">
                                        @if($statusChar)
                                            <div class="att-status">{{ $statusChar }}</div>
                                            @if($timeRange)
                                                <div class="att-time">{{ $timeRange }}</div>
                                            @endif
                                            @if($otMinutes > 0)
                                                <div class="att-ot">OT: {{ $otMinutes }}m</div>
                                            @endif
                                        @endif
                                    </td>
                                @endfor

                                <td class="fw-bold text-success summary-col">{{ $presentCount }}</td>
                                <td class="fw-bold text-danger summary-col">{{ $absentCount }}</td>
                                <td class="fw-bold text-warning summary-col">{{ $halfDayCount }}</td>
                                <td class="fw-bold text-info ot-summary-col">{{ $totalOtMinutes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .attendance-grid {
        font-size: 0.72rem;
    }
    .staff-col,
    .staff-cell {
        min-width: 155px;
        position: sticky;
        left: 0;
        z-index: 5;
        white-space: nowrap;
    }
    .staff-col {
        background: #f8f9fa !important;
        z-index: 10;
    }
    .staff-cell {
        background: #ffffff;
    }
    .day-col {
        min-width: 72px;
        padding: 4px 2px !important;
    }
    .day-name {
        font-size: 0.62rem;
        line-height: 1.1;
    }
    .summary-col {
        min-width: 42px;
    }
    .ot-summary-col {
        min-width: 64px;
        white-space: nowrap;
    }
    .att-cell {
        min-width: 72px;
        padding: 4px 3px !important;
        vertical-align: middle;
    }
    .att-status {
        font-weight: 700;
        font-size: 0.75rem;
        line-height: 1.15;
    }
    .att-time {
        font-size: 0.62rem;
        line-height: 1.2;
        white-space: nowrap;
        color: #1f2937;
        margin-top: 1px;
    }
    .att-ot {
        display: inline-block;
        font-size: 0.58rem;
        font-weight: 600;
        line-height: 1.15;
        white-space: nowrap;
        padding: 1px 4px;
        margin-top: 2px;
        border-radius: 3px;
        background: rgba(0, 0, 0, 0.08);
        color: #111827;
    }
    .bg-soft-danger {
        background-color: rgba(220, 53, 69, 0.1) !important;
    }

    @media print {
        .print-hide, .main-header, .sidebar, .breadcrumb, .btn {
            display: none !important;
        }
        .content-wrapper, .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }
        .card {
            box-shadow: none !important;
            border: none !important;
        }
        .table-responsive {
            overflow: visible !important;
        }
        table {
            font-size: 7pt !important;
            width: 100% !important;
            border-collapse: collapse !important;
        }
        .day-col, .att-cell {
            min-width: 0 !important;
            padding: 2px 1px !important;
        }
        .att-time, .att-ot {
            font-size: 5.5pt !important;
        }
        th, td {
            border: 1px solid #dee2e6 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        th { background-color: #f8f9fa !important; }
        @page {
            size: A4 landscape;
            margin: 0.8cm;
        }
    }
</style>
@endsection