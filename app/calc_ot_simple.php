<?php

// Read .env file manually
$envFile = __DIR__ . '/../.env';
$env = [];
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0 || strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $env[trim($key)] = trim($value, '"');
    }
}

$host = $env['DB_HOST'] ?? 'localhost';
$port = $env['DB_PORT'] ?? '3306';
$dbname = $env['DB_DATABASE'] ?? '';
$username = $env['DB_USERNAME'] ?? '';
$password = $env['DB_PASSWORD'] ?? '';

$dutyIn = '11:00';
$dutyOut = '20:00';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "Connected to database.\n";
    echo "Duty hours: {$dutyIn} to {$dutyOut} (8 hours with 1 hour lunch)\n\n";

    // Get duty hours from companies table if available
    try {
        $stmt = $pdo->query("SELECT attendance_check_in, attendance_check_out FROM companies LIMIT 1");
        $company = $stmt->fetch();
        if ($company && $company['attendance_check_in']) {
            $dutyIn = $company['attendance_check_in'];
        }
        if ($company && $company['attendance_check_out']) {
            $dutyOut = $company['attendance_check_out'];
        }
    } catch (Exception $e) {
        // companies table might not have these columns
    }

    echo "Using duty hours: {$dutyIn} to {$dutyOut}\n\n";

    // Fetch all attendance records with check_in and check_out
    $stmt = $pdo->query("SELECT id, user_id, date, check_in, check_out, overtime_minutes FROM attendances WHERE check_in IS NOT NULL AND check_out IS NOT NULL");
    $records = $stmt->fetchAll();

    echo "Found " . count($records) . " records with check-in/out times.\n\n";

    $updated = 0;
    $skipped = 0;

    $dutyStart = new DateTime('2000-01-01 ' . $dutyIn);
    $dutyEnd = new DateTime('2000-01-01 ' . $dutyOut);
    $dutyMinutes = (int) $dutyStart->diff($dutyEnd)->format('%i') + ($dutyStart->diff($dutyEnd)->format('%h') * 60) - 60; // minus 1 hour lunch

    $updateStmt = $pdo->prepare("UPDATE attendances SET overtime_minutes = ? WHERE id = ?");

    foreach ($records as $rec) {
        $checkIn = new DateTime('2000-01-01 ' . $rec['check_in']);
        $checkOut = new DateTime('2000-01-01 ' . $rec['check_out']);
        $totalMinutes = (int) $checkIn->diff($checkOut)->format('%i') + ($checkIn->diff($checkOut)->format('%h') * 60) - 60; // minus 1 hour lunch

        $otMinutes = max(0, $totalMinutes - $dutyMinutes);

        if ($rec['overtime_minutes'] !== $otMinutes) {
            $updateStmt->execute([$otMinutes, $rec['id']]);
            $updated++;
            echo "Updated: id={$rec['id']}, user_id={$rec['user_id']}, date={$rec['date']}, in={$rec['check_in']}, out={$rec['check_out']} → OT={$otMinutes} min\n";
        } else {
            $skipped++;
        }
    }

    echo "\n========== SUMMARY ==========\n";
    echo "Updated: {$updated}\n";
    echo "Skipped: {$skipped}\n";
    echo "Total:   " . ($updated + $skipped) . "\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
