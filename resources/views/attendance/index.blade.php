@extends('layouts.main')
@section('title', 'Attendance')
@section('content')
<div class="container-fluid px-2">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="attendance-container py-3">
                {{-- Global Date/Bulk Actions -- Admin only --}}
                @if(auth()->user()->isAdmin() || auth()->user()->is_super_admin)
                <div class="card shadow-sm border-0 mb-3" style="border-radius: 12px; overflow: hidden;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            {{-- Date & Navigation --}}
                            <div class="d-flex align-items-center gap-3">
                                <form action="{{ route('attendance.index') }}" method="GET" class="d-flex align-items-center gap-2" x-ref="dateForm">
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle" 
                                            onclick="let d = new Date('{{ $date }}'); d.setUTCDate(d.getUTCDate() - 1); document.getElementById('dateInput').value = d.toISOString().split('T')[0]; this.form.submit();">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <input type="date" name="date" id="dateInput" class="form-control form-control-sm fw-bold border-0 bg-light" 
                                           value="{{ $date }}" onchange="this.form.submit()" style="width: 140px; cursor: pointer;">
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle"
                                            onclick="let d = new Date('{{ $date }}'); d.setUTCDate(d.getUTCDate() + 1); document.getElementById('dateInput').value = d.toISOString().split('T')[0]; this.form.submit();">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                </form>
                                <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill shadow-none" style="background-color: rgba(67, 97, 238, 0.1);">
                                    {{ \Carbon\Carbon::parse($date)->format('D, d M Y') }}
                                </span>
                            </div>

                            {{-- Actions --}}
                            <div class="d-flex gap-2">
                                <form action="{{ route('attendance.bulk.month') }}" method="POST" onsubmit="return confirm('Mark Present for all active staff for the entire month? Holidays and Weekends will be skipped.')">
                                    @csrf
                                    <input type="hidden" name="date" value="{{ $date }}">
                                    <button type="submit" class="btn btn-info btn-sm text-white px-3 fw-medium d-flex align-items-center gap-2 shadow-sm" style="border-radius: 8px;">
                                        <i class="fas fa-calendar-check"></i> Mark Month
                                    </button>
                                </form>
                                <form action="{{ route('attendance.bulk') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="date" value="{{ $date }}">
                                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-medium d-flex align-items-center gap-2 shadow-sm" style="border-radius: 8px;">
                                        <i class="fas fa-users-check"></i> Mark Present
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Staff List --}}
                <div class="list-group shadow-sm border-0" style="border-radius: 12px;">
                    @forelse($users as $user)
                        @php
                            $att = $attendances->firstWhere('user_id', $user->id);
                            $dayName = \Carbon\Carbon::parse($date)->format('l');
                            $isWeekend = in_array(
                                $dayName,
                                array_map('trim', explode(',', $user->effective_weekends ?? '')),
                                true
                            );
                            $isHoliday = in_array($date, $holidays ?? [], true);
                        @endphp
                        <div class="list-group-item p-3 border-0 border-bottom bg-white" 
                             x-data="attendanceRow({{ $user->id }}, '{{ $att->status ?? '' }}', '{{ $att->check_in ?? '' }}', '{{ $att->check_out ?? '' }}', {{ $att->overtime_minutes ?? 0 }}, '{{ \Carbon\Carbon::parse($user->effective_check_in)->format('H:i') }}', '{{ \Carbon\Carbon::parse($user->effective_check_out)->format('H:i') }}', {{ $isWeekend ? 'true' : 'false' }}, {{ $isHoliday ? 'true' : 'false' }})"
                             :inert="loading" :class="{'opacity-75 bg-light': loading}">
                            
                            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap flex-md-nowrap">
                                {{-- User Info --}}
                                <div class="d-flex align-items-center gap-3" style="min-width: 180px;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white shadow-sm" 
                                         style="width: 42px; height: 42px; background: linear-gradient(135deg, #4361ee, #4cc9f0);">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold">{{ $user->name }}</h6>
                                        <span class="small text-muted text-uppercase tracking-wider" style="font-size: 0.7rem;">{{ $user->role }}</span>
                                    </div>
                                </div>

                                {{-- Time Inputs & Status --}}
                                <div class="d-flex align-items-center gap-3 flex-grow-1 justify-content-end">
                                    {{-- Time Selectors -- Admin can edit, Staff see read-only current time --}}
                                    @php
                                        $isAdmin = auth()->user()->isAdmin() || auth()->user()->is_super_admin;
                                        $currentTime = now()->format('H:i');
                                    @endphp
                                    <div class="d-flex gap-2" x-show="status === 'present' || status === 'half_day'" x-transition>
                                        <div class="input-group input-group-sm" style="width: 115px;">
                                            <span class="input-group-text bg-white border-end-0 text-muted" style="font-size: 0.7rem;">IN</span>
                                            <input type="time" 
                                                x-model="checkIn" 
                                                class="form-control border-start-0" 
                                                @change="overtimeMinutes = calculateOvertime(); overtimeManual = false; save()"
                                                {{ $isAdmin ? '' : 'readonly' }}
                                                value="{{ $isAdmin ? ($att->check_in ?? '') : $currentTime }}"
                                                {{ $isAdmin ? '' : 'disabled' }}
                                            >
                                        </div>
                                        <div class="input-group input-group-sm" style="width: 115px;">
                                            <span class="input-group-text bg-white border-end-0 text-muted" style="font-size: 0.7rem;">OUT</span>
                                            <input type="time" 
                                                x-model="checkOut" 
                                                class="form-control border-start-0" 
                                                @change="overtimeMinutes = calculateOvertime(); overtimeManual = false; save()"
                                                {{ $isAdmin ? '' : 'readonly' }}
                                                value="{{ $isAdmin ? ($att->check_out ?? '') : $currentTime }}"
                                                {{ $isAdmin ? '' : 'disabled' }}
                                            >
                                        </div>
                                    {{-- Overtime Minutes (Auto-calculated) --}}
                                        <div class="input-group input-group-sm" style="width: 115px;">
                                            <span class="input-group-text bg-white border-end-0 text-muted" style="font-size: 0.7rem;">OT (min)</span>
                                            <input type="number" x-model="overtimeMinutes" class="form-control border-start-0" min="0" @change="overtimeManual = true; save()" style="width: 70px;">
                                        <span class="form-text text-muted small" style="font-size: 0.65rem;">auto</span>
                                        </div>
                                    </div>

                                    {{-- Status Radio Buttons --}}
                                    <div class="status-btn-group d-flex p-1 bg-light rounded-pill shadow-inner" style="background-color: #f1f3f5 !important;">
                                        <div class="px-1">
                                            <input type="radio" class="btn-check" name="status_{{ $user->id }}" id="s_p_{{ $user->id }}" value="present" x-model="status" @change="updateStatus('present')">
                                            <label class="btn btn-sm btn-status rounded-pill px-3 py-1" for="s_p_{{ $user->id }}" :class="status === 'present' ? 'btn-success text-white shadow-sm' : 'text-muted'">P</label>
                                        </div>
                                        <div class="px-1">
                                            <input type="radio" class="btn-check" name="status_{{ $user->id }}" id="s_h_{{ $user->id }}" value="half_day" x-model="status" @change="updateStatus('half_day')">
                                            <label class="btn btn-sm btn-status rounded-pill px-3 py-1" for="s_h_{{ $user->id }}" :class="status === 'half_day' ? 'btn-warning text-white shadow-sm' : 'text-muted'">H</label>
                                        </div>
                                        <div class="px-1">
                                            <input type="radio" class="btn-check" name="status_{{ $user->id }}" id="s_a_{{ $user->id }}" value="absent" x-model="status" @click="updateStatus('absent')">
                                            <label class="btn btn-sm btn-status rounded-pill px-3 py-1" for="s_a_{{ $user->id }}" :class="status === 'absent' ? 'btn-danger text-white shadow-sm' : 'text-muted'">A</label>
                                        </div>
                                        @if($isWeekend)
                                        <div class="px-1">
                                            <input type="radio" class="btn-check" name="status_{{ $user->id }}" id="s_wo_{{ $user->id }}" value="week_off" x-model="status" @change="updateStatus('week_off')">
                                            <label class="btn btn-sm btn-status rounded-pill px-3 py-1" for="s_wo_{{ $user->id }}" :class="status === 'week_off' ? 'btn-secondary text-white shadow-sm' : 'text-muted'">WO</label>
                                        </div>
                                        @endif
                                        @if($isHoliday)
                                        <div class="px-1">
                                            <input type="radio" class="btn-check" name="status_{{ $user->id }}" id="s_hd_{{ $user->id }}" value="holiday" x-model="status" @change="updateStatus('holiday')">
                                            <label class="btn btn-sm btn-status rounded-pill px-3 py-1" for="s_hd_{{ $user->id }}" :class="status === 'holiday' ? 'btn-secondary text-white shadow-sm' : 'text-muted'">HD</label>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 bg-white">
                            <i class="fas fa-users-slash fa-3x text-light mb-3"></i>
                            <p class="text-muted">No active staff found for this company.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-soft-primary { background-color: rgba(67, 97, 238, 0.1); }
    .btn-status { font-weight: 600; transition: all 0.2s ease; border: none; }
    .btn-status:hover { background-color: rgba(0,0,0,0.05); }
    .shadow-inner { box-shadow: inset 0 2px 4px rgba(0,0,0,0.06); }
    [x-cloak] { display: none !important; }
</style>

<script>
function attendanceRow(userId, initialStatus, initialCheckIn, initialCheckOut, initialOvertimeMinutes, defaultIn, defaultOut, isWeekend, isHoliday) {
    return {
        userId: userId,
        status: initialStatus,
        checkIn: initialCheckIn || defaultIn,
        checkOut: initialCheckOut || defaultOut,
        overtimeMinutes: initialOvertimeMinutes || 0,
        overtimeManual: false,
        defaultIn: defaultIn,
        defaultOut: defaultOut,
        isWeekend: isWeekend,
        isHoliday: isHoliday,
        loading: false,
        saved: { status: initialStatus, checkIn: initialCheckIn || null, checkOut: initialCheckOut || null, overtimeMinutes: initialOvertimeMinutes || 0 },

        calculateOvertime() {
            if (!this.checkIn || !this.checkOut) return 0;

            const durationMinutes = (start, end) => {
                const startTime = new Date('2000-01-01T' + start);
                const endTime = new Date('2000-01-01T' + end);
                let duration = (endTime - startTime) / (1000 * 60);
                if (duration < 0) duration += 24 * 60;
                return duration;
            };

            const workedMinutes = Math.max(0, durationMinutes(this.checkIn, this.checkOut) - 60);
            if (this.isWeekend) return workedMinutes;

            const dutyMinutes = Math.max(0, durationMinutes(this.defaultIn, this.defaultOut) - 60);
            return Math.max(0, Math.round(workedMinutes - dutyMinutes));
        },

        async updateStatus(newStatus) {
            this.status = newStatus;
            
            if (newStatus === 'present' || newStatus === 'half_day') {
                if (!this.checkIn) this.checkIn = this.defaultIn;
                if (!this.checkOut) this.checkOut = this.defaultOut;
                // Auto-calculate OT when status changes to present
                this.overtimeMinutes = this.calculateOvertime();
            } else {
                // week_off, holiday, absent, leave: clear times and OT
                this.checkIn = null;
                this.checkOut = null;
                this.overtimeMinutes = 0;
            }
            this.overtimeManual = false;

            await this.save();
        },

        async save() {
            this.loading = true;
            try {
                // Get user's geolocation before saving
                const pastCorrection = @json($isAdmin && $date < now()->toDateString());
                const absentToday = @json($isAdmin && $date === now()->toDateString()) && this.status === 'absent';
                const location = (pastCorrection || absentToday) ? null : await this.getLocation();

                const response = await fetch('{{ route('attendance.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        user_id: this.userId,
                        date: '{{ $date }}',
                        status: this.status,
                        check_in: this.checkIn,
                        check_out: this.checkOut,
                        overtime_minutes: this.overtimeMinutes,
                        overtime_manual: this.overtimeManual,
                        latitude: location?.latitude ?? null,
                        longitude: location?.longitude ?? null
                    })
                });

                if (!response.ok) {
                    const errorData = await response.json();
                    throw new Error(errorData.message || 'Server error');
                }

                const result = await response.json();
                if (!result.success || !result.attendance) throw new Error(result.message || 'Attendance was not saved.');
                this.overtimeMinutes = result.attendance.overtime_minutes;
                this.saved = {status: this.status, checkIn: this.checkIn, checkOut: this.checkOut, overtimeMinutes: this.overtimeMinutes};
                this.overtimeManual = false;
            } catch (error) {
                Object.assign(this, this.saved);
                this.overtimeManual = false;
                alert(error.message);
                console.error('Failed to save attendance:', error);
            } finally {
                this.loading = false;
            }
        },

        getLocation() {
            return new Promise((resolve) => {
                if (!navigator.geolocation) {
                    resolve(null);
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => resolve({
                        latitude: pos.coords.latitude,
                        longitude: pos.coords.longitude
                    }),
                    () => resolve(null),
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            });
        }
    }
}
</script>
@endsection