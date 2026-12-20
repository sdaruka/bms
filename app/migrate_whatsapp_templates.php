
<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('config')->set('app.env', getenv('APP_ENV') ?: 'production');

$sourceWaba = '1263233469061211';
$destinationWaba = '1457437465832053';
$version = 'v25.0';

$token = config('services.whatsapp.access_token');

if (!$token) {
    exit("ERROR: Set WHATSAPP_ACCESS_TOKEN in .env first.\n");
}

$templatesToCopy = [
    'payment_pending_reminder',
    'order_cancelled_notification',
    'payment_received_confirmation',
    'order_delivered_confirmation',
    'order_processing_update',
    'order_confirmed',
];

function metaRequest($method, $url, $token, $payload = null)
{
    $ch = curl_init($url);

    $headers = [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ];

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 60,
    ]);

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception($error);
    }

    curl_close($ch);

    return [
        'http' => $httpCode,
        'data' => json_decode($response, true),
        'raw' => $response,
    ];
}

$base = "https://graph.facebook.com/$version";

try {
    // Fetch source templates
    echo "Reading source templates...\n";

    $source = metaRequest(
        'GET',
        "$base/$sourceWaba/message_templates?limit=100&fields=name,language,status,category,components",
        $token
    );

    if ($source['http'] !== 200) {
        throw new Exception("Source fetch failed: " . $source['raw']);
    }

    // Fetch destination templates
    echo "Checking destination templates...\n";

    $destination = metaRequest(
        'GET',
        "$base/$destinationWaba/message_templates?limit=100&fields=name,language,status",
        $token
    );

    if ($destination['http'] !== 200) {
        throw new Exception("Destination fetch failed: " . $destination['raw']);
    }

    $existing = [];

    foreach (($destination['data']['data'] ?? []) as $item) {
        $existing[$item['name'] . '|' . $item['language']] = true;
    }

    $copied = 0;
    $skipped = 0;
    $failed = 0;

    foreach (($source['data']['data'] ?? []) as $template) {

        if (!in_array($template['name'], $templatesToCopy, true)) {
            continue;
        }

        $key = $template['name'] . '|' . $template['language'];

        echo "\nProcessing: {$template['name']}\n";

        if (isset($existing[$key])) {
            echo "SKIPPED: Already exists in destination.\n";
            $skipped++;
            continue;
        }

        if (($template['status'] ?? '') !== 'APPROVED') {
            echo "SKIPPED: Source template is not approved.\n";
            $skipped++;
            continue;
        }

        $payload = [
            'name' => $template['name'],
            'language' => $template['language'],
            'category' => $template['category'],
            'components' => $template['components'],
        ];

        $result = metaRequest(
            'POST',
            "$base/$destinationWaba/message_templates",
            $token,
            $payload
        );

        if ($result['http'] >= 200 && $result['http'] < 300) {
            echo "SUBMITTED: " .
                json_encode($result['data']) . "\n";
            $copied++;
        } else {
            echo "FAILED: {$result['raw']}\n";
            $failed++;
        }
    }

    echo "\n========== MIGRATION SUMMARY ==========\n";
    echo "Submitted: $copied\n";
    echo "Skipped:   $skipped\n";
    echo "Failed:    $failed\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
