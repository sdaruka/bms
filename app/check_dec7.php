<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;

$rec = Attendance::where('user_id', 181)->where('date', '2026-12-07')->first();
if ($rec) {
    echo 'id=' . $rec->id . ', status=' . $rec->status . ', check_in=' . $rec->check_in . ', check_out=' . $rec->check_out . ', overtime_minutes=' . $rec->overtime_minutes . "\n";
} else {
    echo 'No record found for 2026-12-07 user 181' . "\n";
}
