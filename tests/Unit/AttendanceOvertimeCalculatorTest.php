<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\AttendanceOvertimeCalculator;
use Tests\TestCase;

class AttendanceOvertimeCalculatorTest extends TestCase
{
    public function test_weekend_work_is_all_counted_as_overtime(): void
    {
        $user = User::make([
            'attendance_check_in' => '11:00',
            'attendance_check_out' => '20:00',
            'weekends' => 'Monday',
        ]);

        $minutes = (new AttendanceOvertimeCalculator())->calculate(
            $user,
            '2026-12-14',
            'present',
            '11:00',
            '22:00'
        );

        $this->assertSame(600, $minutes);
    }

    public function test_regular_day_counts_only_minutes_beyond_scheduled_hours(): void
    {
        $user = User::make([
            'attendance_check_in' => '11:00',
            'attendance_check_out' => '20:00',
            'weekends' => 'Monday',
        ]);

        $minutes = (new AttendanceOvertimeCalculator())->calculate(
            $user,
            '2026-12-15',
            'present',
            '11:00',
            '22:00'
        );

        $this->assertSame(120, $minutes);
    }

    public function test_absent_staff_have_no_overtime(): void
    {
        $user = User::make([
            'attendance_check_in' => '11:00',
            'attendance_check_out' => '20:00',
            'weekends' => 'Monday',
        ]);

        $minutes = (new AttendanceOvertimeCalculator())->calculate(
            $user,
            '2026-12-14',
            'absent',
            '11:00',
            '22:00'
        );

        $this->assertSame(0, $minutes);
    }
}
