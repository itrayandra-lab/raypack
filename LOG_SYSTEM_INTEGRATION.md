# Log System Integration

This application is integrated with Log System Global for centralized logging using Laravel Queue (non-blocking).

## Configuration

Add these variables to your `.env` file:

```env
LOG_SYSTEM_ENABLED=true
LOG_SYSTEM_URL=http://localhost:8080
LOG_SYSTEM_DOMAIN=erp.rayandra.com
QUEUE_CONNECTION=database
```

## Environment Variables

- `LOG_SYSTEM_ENABLED`: Enable/disable log system integration (true/false)
- `LOG_SYSTEM_URL`: Base URL of the Log System server (without /api/logs)
- `LOG_SYSTEM_DOMAIN`: Your application domain identifier
- `QUEUE_CONNECTION`: Queue driver (database recommended)

## Queue Worker

Log System menggunakan Laravel Queue untuk mengirim log secara asynchronous (non-blocking).

### Start Queue Worker

```bash
# Development
php artisan queue:work

# Production (with supervisor)
php artisan queue:work --queue=default --tries=3 --timeout=60
```

Lihat `LOG_SYSTEM_QUEUE_SETUP.md` untuk setup lengkap.

## Usage

The `LogSystemHelper` class provides methods to send logs to the Log System.

### Basic Usage

```php
use App\Helpers\LogSystemHelper;

// Send info log (non-blocking via queue)
LogSystemHelper::info('category', 'message', [
    'key' => 'value'
]);

// Send error log
LogSystemHelper::error('category', 'message', [
    'error_details' => 'something went wrong'
]);

// Send with user data
LogSystemHelper::info('auth', 'User logged in', [
    'ip' => '192.168.1.1'
], [
    'user_id' => 123,
    'user_email' => 'user@example.com',
    'user_name' => 'John Doe'
]);
```

### Available Log Levels

- `emergency()` - System is unusable
- `alert()` - Action must be taken immediately
- `critical()` - Critical conditions
- `error()` - Runtime errors
- `warning()` - Warning messages
- `notice()` - Normal but significant events
- `info()` - Informational messages
- `debug()` - Debug-level messages

## Current Integrations

### 1. Login Activities (LoginController)

All login activities are logged:
- Successful login
- Failed login - user not found
- Failed login - inactive account
- Failed login - wrong password

### 2. Data Deletion (ModelDeletionObserver)

All model deletions are automatically logged with:
- Model name
- Deleted record ID
- User who performed the deletion

## How It Works

1. Application calls `LogSystemHelper::info()` or other methods
2. LogSystemHelper creates `SendLogToSystemJob` and dispatches to queue
3. Application continues immediately without waiting (non-blocking)
4. Queue worker picks up the job and sends log to Log System
5. If failed, log is saved to local log as fallback

## Benefits

- **Non-blocking**: Application doesn't wait for Log System response
- **Performance**: User requests are faster with no delay
- **Reliability**: Auto-retry if Log System is down
- **Scalability**: Can add more workers for high load

## Testing

Run the test script to verify the queue integration:

```bash
# Test dispatching jobs
php test-queue-logging.php

# Process the jobs
php artisan queue:work
```

## Viewing Logs

Access the Log System dashboard at:
```
http://localhost:8080/dashboard
```

## Troubleshooting

### Jobs Not Processing

1. Make sure queue worker is running: `php artisan queue:work`
2. Check `jobs` table in database
3. Check `failed_jobs` table for failed jobs

### Logs Not Appearing

1. Check if `LOG_SYSTEM_ENABLED=true` in `.env`
2. Verify queue worker is running
3. Check the Log System dashboard for any errors
4. Review local logs in `storage/logs/` for fallback entries

### Queue Worker Stopped

1. Use supervisor for auto-restart (see `LOG_SYSTEM_QUEUE_SETUP.md`)
2. Check memory limit
3. Monitor with `php artisan queue:monitor`
