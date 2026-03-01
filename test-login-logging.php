<?php

// Simulate Laravel environment for testing
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'Test Browser';
$_SERVER['REQUEST_URI'] = '/test';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST'] = 'localhost';

echo "Testing Login Logging Integration...\n\n";

// Test sending a login success log
echo "1. Testing Login Success Log...\n";

$logData = [
    'level' => 'info',
    'category' => 'auth',
    'message' => 'Login berhasil',
    'context' => [
        'remember_me' => true,
        'company_count' => 2,
        'active_company_id' => 'all',
        'timestamp' => date('Y-m-d H:i:s')
    ],
    'user_id' => '123',
    'user_email' => 'test@example.com',
    'user_name' => 'Test User',
    'ip_address' => '127.0.0.1',
    'user_agent' => 'Test Browser',
    'url' => 'http://localhost/test',
    'method' => 'POST'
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
} else {
    echo "   ✅ HTTP Code: $httpCode\n";
    echo "   Response: $response\n\n";
}

// Test sending a login failed log
echo "2. Testing Login Failed Log (Wrong Password)...\n";

$logData = [
    'level' => 'warning',
    'category' => 'security',
    'message' => 'Login gagal - Password salah',
    'context' => [
        'timestamp' => date('Y-m-d H:i:s')
    ],
    'user_id' => '123',
    'user_email' => 'test@example.com',
    'user_name' => 'Test User',
    'ip_address' => '127.0.0.1',
    'user_agent' => 'Test Browser',
    'url' => 'http://localhost/test',
    'method' => 'POST'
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
} else {
    echo "   ✅ HTTP Code: $httpCode\n";
    echo "   Response: $response\n\n";
}

// Test sending a login failed log (user not found)
echo "3. Testing Login Failed Log (User Not Found)...\n";

$logData = [
    'level' => 'warning',
    'category' => 'security',
    'message' => 'Login gagal - User tidak ditemukan',
    'context' => [
        'login_field' => 'nonexistent@example.com',
        'timestamp' => date('Y-m-d H:i:s')
    ],
    'ip_address' => '127.0.0.1',
    'user_agent' => 'Test Browser',
    'url' => 'http://localhost/test',
    'method' => 'POST'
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
} else {
    echo "   ✅ HTTP Code: $httpCode\n";
    echo "   Response: $response\n\n";
}

echo "✅ All login logging tests completed!\n";
echo "Check the Log System dashboard at http://localhost:8080/dashboard to view the logs.\n";
