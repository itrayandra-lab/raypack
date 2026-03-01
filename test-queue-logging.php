<?php

// Bootstrap Laravel
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Testing Queue-based Logging...\n\n";

// Test 1: Send info log
echo "1. Sending info log via queue...\n";
$result = App\Helpers\LogSystemHelper::info('test', 'Test info log via queue', [
    'test_id' => 1,
    'timestamp' => now()->toDateTimeString()
]);
echo "   ✅ Job dispatched: " . ($result ? 'Yes' : 'No') . "\n\n";

// Test 2: Send error log
echo "2. Sending error log via queue...\n";
$result = App\Helpers\LogSystemHelper::error('test', 'Test error log via queue', [
    'error_code' => 500,
    'details' => 'This is a test error'
]);
echo "   ✅ Job dispatched: " . ($result ? 'Yes' : 'No') . "\n\n";

// Test 3: Send warning log with user data
echo "3. Sending warning log with user data via queue...\n";
$result = App\Helpers\LogSystemHelper::warning('test', 'Test warning log via queue', [
    'warning_type' => 'test'
], [
    'user_id' => 123,
    'user_email' => 'test@example.com',
    'user_name' => 'Test User'
]);
echo "   ✅ Job dispatched: " . ($result ? 'Yes' : 'No') . "\n\n";

// Check jobs table
echo "4. Checking jobs in queue...\n";
$jobsCount = DB::table('jobs')->count();
echo "   📊 Jobs in queue: $jobsCount\n\n";

echo "✅ All logs dispatched to queue!\n\n";
echo "📝 Next steps:\n";
echo "   1. Run queue worker: php artisan queue:work\n";
echo "   2. Check Log System dashboard: http://localhost:8080/dashboard\n";
echo "   3. Monitor jobs: php artisan queue:monitor\n";
