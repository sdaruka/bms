<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceOvertimeCalculator;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index(Request $request, AttendanceOvertimeCalculator $overtimeCalculator) {
        $user = auth()->user();
        $isAdmin = $user->isAdmin() || $user->is_super_admin;
        $companyId = $user->company_id;
        $company = $user->company;

        // Staff can only view today's date
        if (!$isAdmin) {
            $date = now()->format('Y-m-d');
        } else {
            $request->validate(['date' => 'sometimes|date_format:Y-m-d']);
            $date = $request->input('date', now()->toDateString());
        }

        // Staff can only see their own attendance; admin sees all (company-scoped)
        $userId = $isAdmin ? null : auth()->id();

        $users = \App\Models\User::whereIn('role', ['tailor', 'artisan', 'staff'])
            ->where('is_active', true)
            ->where('company_id', $companyId)
            ->when(!$isAdmin, fn($q) => $q->where('id', auth()->id()))
            ->get();

        $attendances = \App\Models\Attendance::where('date', $date)
            ->where('company_id', $companyId)
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->get();

        // Fetch holidays for this company
        $holidays = $company->holidays()->pluck('date')->toArray();
        $dayName = Carbon::parse($date)->format('l');

        // Auto-mark all active staff when opening a date with no records
        // Only applies to today or past dates (not future)
        // Weekoffs and holidays are marked with null times instead of default times
        if ($attendances->isEmpty() && !Carbon::parse($date)->isFuture() && $users->isNotEmpty()) {
            $companyId = auth()->user()->company_id;
            $now = now();

            $records = $users->map(fn($user) => [
                'user_id'   => $user->id,
                'date'      => $date,
                'company_id'=> $companyId,
                'status'    => $this->getStatusForDate($user, $date, $dayName, $holidays),
                'check_in'  => null,
                'check_out' => null,
                'overtime_minutes' => 0,
                'notes'     => null,
                'created_at'=> $now,
                'updated_at'=> $now,
            ])->toArray();

            DB::transaction(function () use ($records) {
                Attendance::upsert(
                    $records,
                    ['user_id', 'date', 'company_id'],
                    ['status', 'check_in', 'check_out', 'overtime_minutes', 'updated_at']
                );
            });

            // Re-fetch so the view gets the newly created records
            $attendances = \App\Models\Attendance::where('date', $date)
                ->where('company_id', $companyId)
                ->when($userId, fn($q) => $q->where('user_id', $userId))
                ->get();
        }

        foreach ($users as $user) {
            $attendance = $attendances->firstWhere('user_id', $user->id);
            if ($attendance && (int) $attendance->overtime_minutes === 0) {
                $attendance->overtime_minutes = $overtimeCalculator->calculate(
                    $user,
                    $date,
                    $attendance->status,
                    $attendance->check_in,
                    $attendance->check_out
                );
            }
        }

        return view('attendance.index', compact('users', 'attendances', 'date', 'company', 'holidays', 'isAdmin'));
    }

    /**
     * Determine attendance status for a given date based on user weekends and company holidays.
     */
    private function getStatusForDate($user, string $date, string $dayName, array $holidays): string
    {
        $staffWeekends = array_map('trim', explode(',', $user->effective_weekends ?? ''));
        if (in_array($dayName, $staffWeekends, true)) {
            return 'week_off';
        }
        if (in_array($date, $holidays, true)) {
            return 'holiday';
        }
        return 'present';
    }

    public function store(Request $request, AttendanceOvertimeCalculator $overtimeCalculator) {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date_format:Y-m-d',
            'status' => 'required|in:present,absent,half_day,leave,week_off,holiday',
            'check_in' => 'nullable',
            'check_out' => 'nullable',
            'overtime_minutes' => 'nullable|integer|min:0',
            'overtime_manual' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $companyId = auth()->user()->company_id;
        abort_unless($companyId, 403);
        $user = User::where('company_id', $companyId)->findOrFail($validated['user_id']);
        $company = $user->company;
        $isAdmin = auth()->user()->isAdmin() || auth()->user()->is_super_admin;

        // Only admin/superadmin can edit attendance; staff can only view their own
        if (!$isAdmin && auth()->id() !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: You can only mark your own attendance.'
            ], 403);
        }

        // Staff can only mark attendance for today (no backdated or future dates)
        if (!$isAdmin) {
            $today = now()->format('Y-m-d');
            if ($validated['date'] !== $today) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only mark attendance for today.'
                ], 403);
            }
        }

        // Location validation: if company has location set, user must be within radius
        $today = now()->toDateString();
        $skipLocation = $isAdmin && ($validated['date'] < $today
            || ($validated['date'] === $today && $validated['status'] === 'absent'));
        if (!$skipLocation && $company->company_latitude && $company->company_longitude && $company->company_location_radius) {
            $userLat = $validated['latitude'] ?? null;
            $userLng = $validated['longitude'] ?? null;

            if (!$userLat || !$userLng) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location access is required to mark attendance. Please allow location access.'
                ], 403);
            }

            $distance = $this->getDistanceFromLatLonInMeters(
                $company->company_latitude,
                $company->company_longitude,
                $userLat,
                $userLng
            );

            if ($distance > $company->company_location_radius) {
                return response()->json([
                    'success' => false,
                    'message' => "You are outside the allowed attendance radius ({$distance}m > {$company->company_location_radius}m). Please move closer to the company location."
                ], 403);
            }
        }

        $checkIn = $validated['check_in'] ?? null;
        $checkOut = $validated['check_out'] ?? null;

        // No work times or overtime on absent days, week offs and holidays.
        if (in_array($validated['status'], ['absent', 'week_off', 'holiday'], true)) {
            $checkIn = null;
            $checkOut = null;
            $overtimeMinutes = 0;
        } else {
            $overtimeMinutes = !empty($validated['overtime_manual'])
                ? ($validated['overtime_minutes'] ?? 0)
                : $overtimeCalculator->calculate(
                    $user,
                    $validated['date'],
                    $validated['status'],
                    $checkIn,
                    $checkOut
                );
        }

        $attendance = \App\Models\Attendance::updateOrCreate(
            [
                'user_id' => $validated['user_id'],
                'date' => $validated['date'],
                'company_id' => $companyId
            ],
            [
                'status' => $validated['status'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'overtime_minutes' => $overtimeMinutes,
                'notes' => $validated['notes'] ?? null
            ]
        );

        return response()->json(['success' => true, 'attendance' => $attendance]);
    }

    /**
     * Calculate distance between two lat/lng points in meters using Haversine formula.
     */
    private function getDistanceFromLatLonInMeters($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distanceKm = $earthRadiusKm * $c;

        return $distanceKm * 1000; // meters
    }

    public function bulkStore(Request $request, AttendanceOvertimeCalculator $overtimeCalculator) {
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            abort(403, 'Only admin or staff can bulk mark attendance.');
        }

        $request->validate(['date' => 'sometimes|date_format:Y-m-d']);
            $date = $request->input('date', now()->toDateString());
        $companyId = $user->company_id;
        $staff = User::whereIn('role', ['tailor', 'artisan', 'staff'])
            ->where('is_active', true)
            ->where('company_id', $companyId)
            ->get();

        $company = $user->company;
        $companyId = $company->id;
        $holidays = $company->holidays()->pluck('date')->toArray();
        $dayName = Carbon::parse($date)->format('l');
        $now = now();

        $records = [];
        foreach ($staff as $user) {
            $status = $this->getStatusForDate($user, $date, $dayName, $holidays);
            $records[] = [
                'user_id' => $user->id,
                'date' => $date,
                'company_id' => $companyId,
                'status' => $status,
                'check_in' => null,
                'check_out' => null,
                'overtime_minutes' => 0,
                'notes' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($records) {
            Attendance::upsert(
                $records, 
                ['user_id', 'date', 'company_id'], // Unique constraints
                ['status', 'check_in', 'check_out', 'overtime_minutes', 'updated_at'] // Columns to update if exists
            );
        });

        return redirect()->back()->with('success', 'Attendance marked for all staff.');
    }

    public function bulkMonthStore(Request $request, AttendanceOvertimeCalculator $overtimeCalculator) {
        $user = auth()->user();
        if (!in_array($user->role, ['admin', 'staff'], true)) {
            abort(403, 'Only admin or staff can bulk mark attendance.');
        }

        $month = Carbon::parse($request->input('date', date('Y-m-d')))->format('Y-m');
        $companyId = $user->company_id;
        $staff = User::whereIn('role', ['tailor', 'artisan', 'staff'])
            ->where('is_active', true)
            ->where('company_id', $companyId)
            ->get();

        $daysInMonth = Carbon::parse($month)->daysInMonth;
        $company = $user->company;
        $companyId = $company->id;

        // Fetch settings
        $holidays = $company->holidays()->pluck('date')->toArray();
        $now = now();

        $records = [];

        foreach ($staff as $user) {
            $staffWeekends = array_map('trim', explode(',', $user->effective_weekends ?? ''));
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = $month . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                $carbonDate = Carbon::parse($date);
                
                if ($carbonDate->isFuture()) continue;
                
                $dayName = $carbonDate->format('l');
                
                // Weekends -> week_off status (record created so it shows on reports/payslip)
                if (in_array($dayName, $staffWeekends, true)) {
                    $records[] = [
                        'user_id' => $user->id,
                        'date' => $date,
                        'company_id' => $companyId,
                        'status' => 'week_off',
                        'check_in' => null,
                        'check_out' => null,
                        'overtime_minutes' => 0,
                        'notes' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    continue;
                }
                
                // Holidays -> holiday status
                if (in_array($date, $holidays, true)) {
                    $records[] = [
                        'user_id' => $user->id,
                        'date' => $date,
                        'company_id' => $companyId,
                        'status' => 'holiday',
                        'check_in' => null,
                        'check_out' => null,
                        'overtime_minutes' => 0,
                        'notes' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    continue;
                }

                $records[] = [
                    'user_id' => $user->id,
                    'date' => $date,
                    'company_id' => $companyId,
                    'status' => 'present',
                    'check_in' => $user->effective_check_in,
                    'check_out' => $user->effective_check_out,
                    'overtime_minutes' => $overtimeCalculator->calculate(
                        $user,
                        $date,
                        'present',
                        $user->effective_check_in,
                        $user->effective_check_out
                    ),
                    'notes' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        // Chunking for performance and limits
        $chunks = array_chunk($records, 500);

        DB::transaction(function () use ($chunks) {
            foreach ($chunks as $chunk) {
                Attendance::upsert(
                    $chunk,
                    ['user_id', 'date', 'company_id'],
                    ['status', 'check_in', 'check_out', 'overtime_minutes', 'updated_at']
                );
            }
        });

        return redirect()->back()->with('success', 'Monthly attendance generated for all active staff (Weekends/Holidays marked as week off/holiday).');
    }

    /**
     * Staff self-attendance page - view today's status and check in/out
     */
    public function selfAttendance() {
        $user = auth()->user();

        // Only staff roles can access self-attendance
        if (!in_array($user->role, ['staff', 'tailor', 'artisan'], true)) {
            abort(403, 'Unauthorized access.');
        }

        $company = $user->company;
        $today = now()->format('Y-m-d');

        $attendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        // Auto-create record if none exists for today
        if (!$attendance) {
            $dayName = now()->format('l');
            $weekends = array_map('trim', explode(',', $user->effective_weekends ?? ''));
            $holidays = $company->holidays()->pluck('date')->toArray();

            $status = 'present';
            if (in_array($dayName, $weekends, true)) {
                $status = 'week_off';
            } elseif (in_array($today, $holidays, true)) {
                $status = 'holiday';
            }

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'date' => $today,
                'company_id' => $company->id,
                'status' => $status,
                'check_in' => null,
                'check_out' => null,
                'overtime_minutes' => 0,
                'notes' => null,
            ]);
        }

        $isWeekend = in_array(now()->format('l'), array_map('trim', explode(',', $user->effective_weekends ?? '')), true);
        $isHoliday = in_array($today, $company->holidays()->pluck('date')->toArray(), true);

        return view('attendance.self', compact('user', 'company', 'attendance', 'today', 'isWeekend', 'isHoliday'));
    }

    /**
     * Staff self check-in/check-out
     */
    public function selfStore(Request $request, AttendanceOvertimeCalculator $overtimeCalculator) {
        $user = auth()->user();

        // Only staff roles can access self-attendance
        if (!in_array($user->role, ['staff', 'tailor', 'artisan'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        $company = $user->company;
        $today = now()->format('Y-m-d');

        $validated = $request->validate([
            'action' => 'required|in:check_in,check_out',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        // Location validation
        if ($company->company_latitude && $company->company_longitude && $company->company_location_radius) {
            $userLat = $validated['latitude'] ?? null;
            $userLng = $validated['longitude'] ?? null;

            if (!$userLat || !$userLng) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location access is required to mark attendance. Please allow location access.'
                ], 403);
            }

            $distance = $this->getDistanceFromLatLonInMeters(
                $company->company_latitude,
                $company->company_longitude,
                $userLat,
                $userLng
            );

            if ($distance > $company->company_location_radius) {
                return response()->json([
                    'success' => false,
                    'message' => "You are outside the allowed attendance radius ({$distance}m > {$company->company_location_radius}m). Please move closer to the company location."
                ], 403);
            }
        }

        $attendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if (!$attendance) {
            $attendance = Attendance::create([
                'user_id' => $user->id,
                'date' => $today,
                'company_id' => $company->id ?? 1,
                'status' => 'present',
                'check_in' => null,
                'check_out' => null,
                'overtime_minutes' => 0,
                'notes' => null,
            ]);
        }

        $currentTime = now()->format('H:i:s');

        if ($validated['action'] === 'check_in') {
            if ($attendance->check_in) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already checked in today.'
                ], 400);
            }
            $attendance->check_in = $currentTime;
            $attendance->status = 'present';
        } elseif ($validated['action'] === 'check_out') {
            if (!$attendance->check_in) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please check in first before checking out.'
                ], 400);
            }
            if ($attendance->check_out) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already checked out today.'
                ], 400);
            }
            $attendance->check_out = $currentTime;

            // Calculate OT
            $otMinutes = $overtimeCalculator->calculate(
                $user,
                $today,
                $attendance->status,
                $attendance->check_in,
                $attendance->check_out
            );
            $attendance->overtime_minutes = $otMinutes;
        }

        $attendance->save();

        return response()->json([
            'success' => true,
            'message' => ucfirst($validated['action']) . ' recorded successfully.',
            'attendance' => $attendance
        ]);
    }
}
