<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Attendance;

$today = date('Y-m-d');
echo "Today: {$today}\n\n";

// Find today's attendance records with future check_out times
$records = Attendance::where('date', $today)
    ->whereNotNull('check_out')
    ->get();

echo "Records with check_out on today: {$records->count()}\n";

foreach ($records as $rec) {
    echo "Fixing: id={$rec->id}, user_id={$rec->user_id}, date={$rec->date}, in={$rec->check_in}, out={$rec->check_out}\n";
    $rec->update(['check_out' => null, 'overtime_minutes' => 0]);
    echo "  -> check_out set to NULL, OT set to 0\n";
}

echo "\nDone.\n";
