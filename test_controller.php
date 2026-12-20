<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

try {
    $controller = $app->make(App\Http\Controllers\Api\WhatsAppController::class);
    echo "WhatsAppController resolved OK\n";
    $reflection = new ReflectionClass($controller);
    $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
    foreach ($methods as $method) {
        echo "  - " . $method->getName() . "\n";
    }
} catch (Throwable $e) {
    echo "Controller resolution failed: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
