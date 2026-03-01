<?php

echo "Testing Log System Connection...\n\n";

// Test 1: Health Check
echo "1. Testing Health Check Endpoint...\n";
$ch = curl_init('http://localhost:8080/api/health');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Domain: erp.rayandra.com'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "   ❌ Error: $error\n";
    echo "   ⚠️  Log System server is not running at http://localhost:8080\n";
    echo "   💡 Please start the Log System server first\n\n";
    exit(1);
} else {
    echo "   ✅ HTTP Code: $httpCode\n";
    echo "   Response: $response\n\n";
}

// Test 2: Send Test Log
echo "2. Testing Send Log Endpoint...\n";
$logData = [
    'level' => 'info',
    'category' => 'test',
    'message' => 'Test log from ERP application',
    'context' => [
        'test_id' => 1,
        'timestamp' => date('Y-m-d H:i:s')
    ],
    'ip_address' => '127.0.0.1',
    'url' => 'http://localhost/test',
    'method' => 'GET'
];

$ch = curl_init('http://localhost:8080/api/logs');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Domain: erp.rayandra.com',
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($logData));

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "   ❌ Error: $error\n\n";
    exit(1);
} else {
    echo "   ✅ HTTP Code: $httpCode\n";
    echo "   Response: $response\n\n";
    
    if ($httpCode === 201) {
        echo "✅ Log System is working correctly!\n";
        echo "You can now use the logging in your application.\n";
    } else {
        echo "⚠️  Unexpected response code. Check the Log System configuration.\n";
    }
}
