<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class AttendanceOvertimeCalculator
{
    public function calculate(
        User $user,
        string $date,
        string $status,
        ?string $checkIn,
        ?string $checkOut
    ): int {
        if (!in_array($status, ['present', 'half_day'], true) || !$checkIn || !$checkOut) {
            return 0;
        }

        $checkInTime = Carbon::parse('2000-01-01 ' . $checkIn);
        $checkOutTime = Carbon::parse('2000-01-01 ' . $checkOut);
        if ($checkOutTime->lessThanOrEqualTo($checkInTime)) {
            $checkOutTime->addDay();
        }

        $workedMinutes = max(0, $checkInTime->diffInMinutes($checkOutTime) - 60);
        $weekends = array_map('trim', explode(',', $user->effective_weekends ?? ''));
        if (in_array(Carbon::parse($date)->format('l'), $weekends, true)) {
            return $workedMinutes;
        }

        $dutyIn = $user->effective_check_in ?? '11:00';
        $dutyOut = $user->effective_check_out ?? '20:00';
        $dutyStart = Carbon::parse('2000-01-01 ' . $dutyIn);
        $dutyEnd = Carbon::parse('2000-01-01 ' . $dutyOut);
        if ($dutyEnd->lessThanOrEqualTo($dutyStart)) {
            $dutyEnd->addDay();
        }

        $dutyMinutes = max(0, $dutyStart->diffInMinutes($dutyEnd) - 60);

        return max(0, $workedMinutes - $dutyMinutes);
    }
}
