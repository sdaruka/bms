<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;
use App\Models\Company;
use Carbon\Carbon;

$today = Carbon::now()->format('Y-m-d');
echo "Today: {$today}\n\n";

// 1. Delete future date attendance records
$futureRecords = Attendance::where('date', '>', $today)->get();
echo "Future date records found: {$futureRecords->count()}\n";

foreach ($futureRecords as $rec) {
    echo "Deleting: id={$rec->id}, user_id={$rec->user_id}, date={$rec->date}, status={$rec->status}\n";
    $rec->delete();
}

echo "\nFuture records deleted.\n\n";

// 2. Recalculate OT for all remaining records
$dutyIn = '11:00';
$dutyOut = '20:00';

$company = \App\Models\Company::first();
if ($company) {
    $dutyIn = $company->attendance_check_in ?? '11:00';
    $dutyOut = $company->attendance_check_out ?? '20:00';
}

echo "Duty hours: {$dutyIn} to {$dutyOut}\n\n";

$attendances = Attendance::whereNotNull('check_in')
    ->whereNotNull('check_out')
    ->get();

echo "Found {$attendances->count()} records with check-in/out.\n\n";

$updated = 0;
$skipped = 0;

$dutyStart = Carbon::parse('2000-01-01 ' . $dutyIn);
$dutyEnd = Carbon::parse('2000-01-01 ' . $dutyOut);
$dutyMinutes = (int) $dutyStart->diffInMinutes($dutyEnd) - 60; // minus 1 hour lunch

// Remove duplicate records (same user_id + date, keep latest updated_at)
$duplicates = Attendance::select('user_id', 'date')
    ->selectRaw('COUNT(*) as cnt, MAX(id) as keep_id')
    ->groupBy('user_id', 'date')
    ->having('cnt', '>', 1)
    ->get();

$dupDeleted = 0;
foreach ($duplicates as $dup) {
    $toDelete = Attendance::where('user_id', $dup->user_id)
        ->where('date', $dup->date)
        ->where('id', '!=', $dup->keep_id)
        ->get();
    foreach ($toDelete as $d) {
        echo "Deleting duplicate: id={$d->id}, user_id={$d->user_id}, date={$d->date}\n";
        $d->delete();
        $dupDeleted++;
    }
}

if ($dupDeleted > 0) {
    echo "\nDeleted {$dupDeleted} duplicate records.\n\n";
    // Refresh attendance list after duplicate removal
    $attendances = Attendance::whereNotNull('check_in')
        ->whereNotNull('check_out')
        ->get();
}

foreach ($attendances as $att) {
    $checkIn = Carbon::parse('2000-01-01 ' . $att->check_in);
    $checkOut = Carbon::parse('2000-01-01 ' . $att->check_out);
    $totalMinutes = (int) $checkIn->diffInMinutes($checkOut) - 60; // minus 1 hour lunch

    // Monday is a weekoff — any work on Monday counts as full OT
    $isMonday = Carbon::parse($att->date)->dayOfWeek === Carbon::MONDAY;
    if ($isMonday && $att->status === 'present') {
        $otMinutes = max(0, $totalMinutes);
    } else {
        $otMinutes = max(0, $totalMinutes - $dutyMinutes);
    }

    if ($att->overtime_minutes !== $otMinutes) {
        $att->update(['overtime_minutes' => $otMinutes]);
        $updated++;
        if ($otMinutes > 0) {
            $dayLabel = $isMonday ? ' (MONDAY/WEEKOFF)' : '';
            echo "Updated: id={$att->id}, user_id={$att->user_id}, date={$att->date}{$dayLabel}, in={$att->check_in}, out={$att->check_out} → OT={$otMinutes} min\n";
        }
    } else {
        $skipped++;
    }
}

echo "\n========== SUMMARY ==========\n";
echo "Future records deleted: {$futureRecords->count()}\n";
echo "OT Updated: {$updated}\n";
echo "OT Skipped: {$skipped}\n";

// 3. Show OT summary for user 181 (RAVI MASTER) for December
echo "\n========== USER 181 DECEMBER OT ==========\n";
$decRecords = Attendance::where('user_id', 181)
    ->where('date', 'like', '2026-12-%')
    ->where('status', 'present')
    ->whereNotNull('check_in')
    ->whereNotNull('check_out')
    ->orderBy('date')
    ->get();

$totalOT = 0;
foreach ($decRecords as $rec) {
    echo "{$rec->date}: {$rec->check_in}–{$rec->check_out} → OT={$rec->overtime_minutes} min\n";
    $totalOT += $rec->overtime_minutes;
}
echo "Total OT minutes: {$totalOT}\n";
echo "Total OT hours: " . round($totalOT / 60, 2) . " hrs\n";
