<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Customer;

$user = User::whereHas('customer')->first();
if ($user) {
    echo "User ID: " . $user->id . " (" . $user->name . ")" . PHP_EOL;
    echo "Role: " . $user->role . PHP_EOL;
    echo "User net_balance: " . $user->net_balance . PHP_EOL;
    
    $customer = $user->customer;
    if ($customer) {
        echo "Customer ID: " . $customer->id . PHP_EOL;
        echo "Customer balance: " . $customer->balance . PHP_EOL;
        echo "Match: " . ($user->net_balance == $customer->balance ? "YES" : "NO") . PHP_EOL;
    } else {
        echo "No customer record found!" . PHP_EOL;
    }
} else {
    echo "No user with customer found." . PHP_EOL;
}
