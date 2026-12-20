@extends('layouts.main')

@section('title', 'My Attendance')
@section('content')
<div class="container-fluid px-2">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-8">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">My Attendance</h5>
                        <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill">
                            {{ \Carbon\Carbon::parse($today)->format('D, d M Y') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Attendance Status Card --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-body p-4 text-center">
                    <h6 class="text-muted mb-3">Today's Status</h6>

                    <div class="d-flex justify-content-around mb-4">
                        <div class="text-center {{ $attendance->status === 'present' ? 'fw-bold text-success' : 'text-muted' }}">
                            <i class="fa-solid fa-circle-check fa-2x mb-2 {{ $attendance->status === 'present' ? 'text-success' : 'text-muted' }}"></i>
                            <div class="fw-bold">{{ strtoupper($attendance->status) }}</div>
                            <small class="text-muted">{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : '--' }}</small>
                        </div>
                        <div class="text-center {{ $attendance->check_out ? 'fw-bold text-success' : 'text-muted' }}">
                            <i class="fa-solid fa-right-from-bracket fa-2x mb-2 {{ $attendance->check_out ? 'text-success' : 'text-muted' }}"></i>
                            <div class="fw-bold">{{ $attendance->check_out ? 'CHECKED OUT' : 'NOT CHECKED OUT' }}</div>
                            <small class="text-muted">{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('H:i') : '--' }}</small>
                        </div>
                        <div class="text-center {{ $attendance->overtime_minutes > 0 ? 'fw-bold text-info' : 'text-muted' }}">
                            <i class="fa-solid fa-clock fa-2x mb-2 text-info"></i>
                            <div class="fw-bold">{{ $attendance->overtime_minutes }} min</div>
                            <small class="text-muted">Overtime</small>
                        </div>
                    </div>

                    {{-- Weekoff / Holiday notice --}}
                    @if($attendance->status === 'week_off')
                        <div class="alert alert-warning border-0 bg-soft-warning text-warning mb-3">
                            <i class="fa-solid fa-calendar-times me-2"></i> Today is your configured week off.
                        </div>
                    @elseif($isHoliday)
                        <div class="alert alert-info border-0 bg-soft-info text-info mb-3">
                            <i class="fa-solid fa-calendar me-2"></i> Today is a company holiday.
                        </div>
                    @endif

                    {{-- Check In / Out Buttons --}}
                    <div class="d-grid gap-2">
                        @if(!$attendance->check_in && !$isWeekend && !$isHoliday)
                            <button id="checkInBtn" class="btn btn-success btn-lg" onclick="markAttendance('check_in')">
                                <i class="fa-solid fa-circle-check me-2"></i> Check In
                            </button>
                        @elseif($attendance->check_in && !$attendance->check_out && !$isWeekend && !$isHoliday)
                            <button id="checkOutBtn" class="btn btn-danger btn-lg" onclick="markAttendance('check_out')">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Check Out
                            </button>
                        @else
                            <button class="btn btn-secondary btn-lg" disabled>
                                <i class="fa-solid fa-check me-2"></i> Attendance Complete
                            </button>
                        @endif
                    </div>

                    @if($isWeekend || $isHoliday)
                        <div class="mt-3">
                            <small class="text-muted">Check-in/check-out is not available on weekends or holidays.</small>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Location Info --}}
            @if($company->company_latitude && $company->company_longitude)
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                <div class="card-body p-3">
                    <h6 class="fw-bold mb-2">Company Location</h6>
                    <p class="small text-muted mb-1">
                        <i class="fa-solid fa-location-dot me-1"></i>
                        {{ $company->company_latitude }}, {{ $company->company_longitude }}
                    </p>
                    <p class="small text-muted mb-0">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Allowed radius: {{ $company->company_location_radius }} meters
                    </p>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<script>
    async function markAttendance(action) {
        const btn = document.getElementById(action === 'check_in' ? 'checkInBtn' : 'checkOutBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-2"></i> Processing...';
        btn.disabled = true;

        try {
            // Get user's geolocation
            const position = await new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                });
            });

            const response = await fetch('{{ route('attendance.self.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    action: action,
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude
                })
            });

            const data = await response.json();

            if (!response.ok) {
                alert(data.message || 'Failed to record attendance.');
                btn.innerHTML = originalText;
                btn.disabled = false;
                return;
            }

            alert(data.message);
            location.reload();
        } catch (err) {
            alert(err.message || 'Location access is required to mark attendance.');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }
</script>
@endsection