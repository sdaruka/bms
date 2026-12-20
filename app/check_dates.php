<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;

$today = date('Y-m-d');
echo "Today: {$today}\n\n";

$future = Attendance::where('date', '>', $today)->get();
echo "Future date records: {$future->count()}\n";
foreach ($future as $r) {
    echo "  id={$r->id}, user_id={$r->user_id}, date={$r->date}, status={$r->status}, in={$r->check_in}, out={$r->check_out}\n";
}

echo "\nToday records:\n";
$todayRecs = Attendance::where('date', $today)->get();
foreach ($todayRecs as $r) {
    echo "  id={$r->id}, user_id={$r->user_id}, status={$r->status}, in={$r->check_in}, out={$r->check_out}, OT={$r->overtime_minutes}\n";
}
