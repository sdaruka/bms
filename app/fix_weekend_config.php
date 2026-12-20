<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Company;

$company = Company::first();
echo "Current weekends: {$company->weekends}\n";

// Update to include Saturday, Sunday, and Monday
$company->update(['weekends' => 'Saturday,Sunday,Monday']);
echo "Updated weekends to: {$company->weekends}\n";
