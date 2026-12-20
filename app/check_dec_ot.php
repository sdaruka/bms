<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;
use Carbon\Carbon;

echo "=== USER 181 DECEMBER 2026 ===\n";
$decRecords = Attendance::where('user_id', 181)
    ->where('date', 'like', '2026-12-%')
    ->where('status', 'present')
    ->whereNotNull('check_in')
    ->whereNotNull('check_out')
    ->orderBy('date')
    ->get();

$totalOT = 0;
foreach ($decRecords as $rec) {
    $dayName = Carbon::parse($rec->date)->format('l');
    $weekend = in_array($dayName, ['Monday']) ? ' (WEEKEND)' : '';
    echo "{$rec->date} ({$dayName}): {$rec->check_in}–{$rec->check_out} → OT={$rec->overtime_minutes} min{$weekend}\n";
    $totalOT += $rec->overtime_minutes;
}
echo "\nTotal OT minutes: {$totalOT}\n";
echo "Total OT hours: " . round($totalOT / 60, 2) . " hrs\n";
