<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('config')->set('app.env', getenv('APP_ENV') ?: 'production');

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;

$company = \App\Models\Company::first();
// Get duty hours from company settings or default 11:00-20:00
$dutyIn = '11:00';
$dutyOut = '20:00';

if ($company) {
    $dutyIn = $company->attendance_check_in ?? '11:00';
    $dutyOut = $company->attendance_check_out ?? '20:00';
}

echo "Duty hours: {$dutyIn} to {$dutyOut} (with 1 hour lunch = 8 hours duty)\n\n";

// Fetch all attendance records with check_in and check_out
$attendances = Attendance::whereNotNull('check_in')
    ->whereNotNull('check_out')
    ->get();

echo "Found {$attendances->count()} attendance records with check-in/out times.\n\n";

$updated = 0;
$skipped = 0;

foreach ($attendances as $att) {
    $checkIn = Carbon::parse('2000-01-01 ' . $att->check_in);
    $checkOut = Carbon::parse('2000-01-01 ' . $att->check_out);
    $dutyStart = Carbon::parse('2000-01-01 ' . $dutyIn);
    $dutyEnd = Carbon::parse('2000-01-01 ' . $dutyOut);

    // Total minutes worked (excluding 1 hour lunch)
    $totalMinutes = (int) (($checkOut - $checkIn) / 60) - 60; // subtract 60 min lunch
    // Duty minutes (8 hours = 480 minutes)
    $dutyMinutes = (int) (($dutyEnd - $dutyStart) / 60) - 60; // subtract 60 min lunch

    $otMinutes = max(0, $totalMinutes - $dutyMinutes);

    if ($otMinutes > 0 || $att->overtime_minutes !== $otMinutes) {
        $att->update(['overtime_minutes' => $otMinutes]);
        $updated++;
        echo "User {$att->user_id} on {$att->date}: check_in={$att->check_in}, check_out={$att->check_out} → OT={$otMinutes} min\n";
    } else {
        $skipped++;
    }
}

echo "\n========== SUMMARY ==========\n";
echo "Updated: {$updated}\n";
echo "Skipped: {$skipped}\n";
echo "Total:   " . ($updated + $skipped) . "\n";
