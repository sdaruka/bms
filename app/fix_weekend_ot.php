<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;
use App\Models\Company;
use Carbon\Carbon;

$today = date('Y-m-d');
echo "Today: {$today}\n\n";

// Get company weekend config
$company = Company::first();
$weekends = $company ? explode(',', $company->weekends ?? 'Saturday,Sunday') : ['Saturday', 'Sunday'];
echo "Configured weekends: " . implode(', ', $weekends) . "\n\n";

// Duty hours
$dutyIn = $company->attendance_check_in ?? '11:00';
$dutyOut = $company->attendance_check_out ?? '20:00';
echo "Duty hours: {$dutyIn} to {$dutyOut}\n\n";

$dutyStart = Carbon::parse('2000-01-01 ' . $dutyIn);
$dutyEnd = Carbon::parse('2000-01-01 ' . $dutyOut);
$dutyMinutes = (int) $dutyStart->diffInMinutes($dutyEnd) - 60; // minus 1 hour lunch

// Get all attendance records with check-in/out
$attendances = Attendance::whereNotNull('check_in')
    ->whereNotNull('check_out')
    ->get();

echo "Found {$attendances->count()} records with check-in/out.\n\n";

$updated = 0;
$skipped = 0;

foreach ($attendances as $att) {
    $checkIn = Carbon::parse('2000-01-01 ' . $att->check_in);
    $checkOut = Carbon::parse('2000-01-01 ' . $att->check_out);
    $totalMinutes = (int) $checkIn->diffInMinutes($checkOut) - 60; // minus 1 hour lunch

    $dayName = Carbon::parse($att->date)->format('l');
    $isWeekend = in_array($dayName, $weekends);

    if ($isWeekend && $att->status === 'present') {
        // Weekend present = full OT (all worked minutes beyond lunch)
        $otMinutes = max(0, $totalMinutes);
        $dayLabel = " ({$dayName}/WEEKEND)";
    } else {
        // Regular day: OT = total - duty minutes
        $otMinutes = max(0, $totalMinutes - $dutyMinutes);
        $dayLabel = '';
    }

    if ($att->overtime_minutes !== $otMinutes) {
        $att->update(['overtime_minutes' => $otMinutes]);
        $updated++;
        if ($otMinutes > 0) {
            echo "Updated: id={$att->id}, user_id={$att->user_id}, date={$att->date}{$dayLabel}, in={$att->check_in}, out={$att->check_out} → OT={$otMinutes} min\n";
        }
    } else {
        $skipped++;
    }
}

echo "\n========== SUMMARY ==========\n";
echo "OT Updated: {$updated}\n";
echo "OT Skipped: {$skipped}\n";
