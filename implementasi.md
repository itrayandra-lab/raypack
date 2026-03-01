# Panduan Implementasi Log System

## Daftar Isi
1. [PHP Native](#1-php-native)
2. [PHP Laravel](#2-php-laravel)
3. [PHP CodeIgniter 4](#3-php-codeigniter-4)
4. [JavaScript/Node.js](#4-javascriptnodejs)
5. [Python](#5-python)
6. [Testing](#6-testing)

---

## 1. PHP Native

### Step 1: Buat File LogSystemClient.php

Simpan file ini di project Anda (misal: `lib/LogSystemClient.php`):

```php
<?php

/**
 * Log System Client for PHP Native
 * 
 * @author Log System Global
 * @version 1.0.0
 */
class LogSystemClient
{
    private $baseUrl;
    private $domain;
    private $timeout = 10;

    /**
     * Constructor
     * 
     * @param string $baseUrl Base URL log system (e.g., http://localhost:8080)
     * @param string $domain Domain aplikasi Anda (e.g., myapp.com)
     */
    public function __construct($baseUrl, $domain)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->domain = $domain;
    }

    /**
     * Send single log
     */
    public function log($level, $category, $message, $context = [])
    {
        $data = [
            'level' => $level,
            'category' => $category,
            'message' => $message,
            'context' => $context,
            'ip_address' => $this->getClientIP(),
            'url' => $this->getCurrentUrl(),
            'method' => $_SERVER['REQUEST_METHOD'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ];

        return $this->sendRequest('POST', '/api/logs', $data);
    }

    /**
     * Send batch logs
     */
    public function logBatch(array $logs)
    {
        return $this->sendRequest('POST', '/api/logs/batch', ['logs' => $logs]);
    }

    /**
     * Shortcut methods
     */
    public function emergency($category, $message, $context = [])
    {
        return $this->log('emergency', $category, $message, $context);
    }

    public function alert($category, $message, $context = [])
    {
        return $this->log('alert', $category, $message, $context);
    }

    public function critical($category, $message, $context = [])
    {
        return $this->log('critical', $category, $message, $context);
    }

    public function error($category, $message, $context = [])
    {
        return $this->log('error', $category, $message, $context);
    }

    public function warning($category, $message, $context = [])
    {
        return $this->log('warning', $category, $message, $context);
    }

    public function notice($category, $message, $context = [])
    {
        return $this->log('notice', $category, $message, $context);
    }

    public function info($category, $message, $context = [])
    {
        return $this->log('info', $category, $message, $context);
    }

    public function debug($category, $message, $context = [])
    {
        return $this->log('debug', $category, $message, $context);
    }

    /**
     * Send HTTP request
     */
    private function sendRequest($method, $endpoint, $data = null)
    {
        try {
            $ch = curl_init($this->baseUrl . $endpoint);
            
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'X-Domain: ' . $this->domain,
                'Content-Type: application/json',
            ]);

            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                error_log("LogSystem Error: " . $error);
                return ['status' => 0, 'error' => $error];
            }

            return [
                'status' => $httpCode,
                'data' => json_decode($response, true)
            ];
        } catch (Exception $e) {
            error_log("LogSystem Exception: " . $e->getMessage());
            return ['status' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get client IP address
     */
    private function getClientIP()
    {
        $ipKeys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];

        foreach ($ipKeys as $key) {
            if (isset($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                return trim($ips[0]);
            }
        }

        return null;
    }

    /**
     * Get current URL
     */
    private function getCurrentUrl()
    {
        if (!isset($_SERVER['HTTP_HOST'])) {
            return null;
        }

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        return $protocol . '://' . $host . $uri;
    }

    /**
     * Set timeout for requests
     */
    public function setTimeout($seconds)
    {
        $this->timeout = $seconds;
        return $this;
    }
}
```

### Step 2: Cara Menggunakan

```php
<?php
require_once 'lib/LogSystemClient.php';

// Initialize logger
$logger = new LogSystemClient('http://localhost:8080', 'myapp.com');

// Log berbagai level
$logger->error('database', 'Connection failed', [
    'host' => 'localhost',
    'port' => 3306,
    'error' => 'Connection timeout'
]);

$logger->warning('cache', 'Cache miss rate high', [
    'rate' => 75,
    'threshold' => 50
]);

$logger->info('auth', 'User logged in', [
    'user_id' => 123,
    'username' => 'john.doe',
    'ip' => $_SERVER['REMOTE_ADDR']
]);

// Batch logging (lebih efisien)
$logs = [];
for ($i = 0; $i < 100; $i++) {
    $logs[] = [
        'level' => 'info',
        'category' => 'process',
        'message' => "Processing item $i",
        'context' => ['item_id' => $i]
    ];
}
$logger->logBatch($logs);
```

### Step 3: Error Handling

```php
<?php
// Wrap dalam try-catch
try {
    $result = $logger->error('payment', 'Payment failed', [
        'amount' => 100000,
        'gateway' => 'stripe'
    ]);
    
    if ($result['status'] === 201) {
        echo "Log sent successfully!";
    } else {
        echo "Failed to send log: " . $result['data']['message'];
    }
} catch (Exception $e) {
    // Jangan biarkan logging error menghentikan aplikasi
    error_log("Failed to send log: " . $e->getMessage());
}
```

---

## 2. PHP Laravel

### Step 1: Buat Service Class

Buat file `app/Services/LogSystemService.php`:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LogSystemService
{
    protected $baseUrl;
    protected $domain;
    protected $timeout = 10;

    public function __construct()
    {
        $this->baseUrl = config('services.logsystem.url');
        $this->domain = config('services.logsystem.domain');
        $this->timeout = config('services.logsystem.timeout', 10);
    }

    public function log($level, $category, $message, $context = [])
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['X-Domain' => $this->domain])
                ->post($this->baseUrl . '/api/logs', [
                    'level' => $level,
                    'category' => $category,
                    'message' => $message,
                    'context' => $context,
                    'ip_address' => request()->ip(),
                    'url' => request()->fullUrl(),
                    'method' => request()->method(),
                    'user_id' => auth()->id(),
                    'user_email' => auth()->user()->email ?? null,
                    'user_name' => auth()->user()->name ?? null,
                ]);

            return $response->json();
        } catch (\Exception $e) {
            Log::error('Failed to send log to LogSystem: ' . $e->getMessage());
            return null;
        }
    }

    public function logBatch(array $logs)
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['X-Domain' => $this->domain])
                ->post($this->baseUrl . '/api/logs/batch', ['logs' => $logs]);

            return $response->json();
        } catch (\Exception $e) {
            Log::error('Failed to send batch logs: ' . $e->getMessage());
            return null;
        }
    }

    // Shortcut methods
    public function emergency($category, $message, $context = [])
    {
        return $this->log('emergency', $category, $message, $context);
    }

    public function alert($category, $message, $context = [])
    {
        return $this->log('alert', $category, $message, $context);
    }

    public function critical($category, $message, $context = [])
    {
        return $this->log('critical', $category, $message, $context);
    }

    public function error($category, $message, $context = [])
    {
        return $this->log('error', $category, $message, $context);
    }

    public function warning($category, $message, $context = [])
    {
        return $this->log('warning', $category, $message, $context);
    }

    public function notice($category, $message, $context = [])
    {
        return $this->log('notice', $category, $message, $context);
    }

    public function info($category, $message, $context = [])
    {
        return $this->log('info', $category, $message, $context);
    }

    public function debug($category, $message, $context = [])
    {
        return $this->log('debug', $category, $message, $context);
    }
}
```

### Step 2: Konfigurasi

Tambahkan di `config/services.php`:

```php
return [
    // ... existing services
    
    'logsystem' => [
        'url' => env('LOGSYSTEM_URL', 'http://localhost:8080'),
        'domain' => env('LOGSYSTEM_DOMAIN', 'myapp.com'),
        'timeout' => env('LOGSYSTEM_TIMEOUT', 10),
    ],
];
```

Tambahkan di `.env`:

```env
LOGSYSTEM_URL=http://localhost:8080
LOGSYSTEM_DOMAIN=myapp.com
LOGSYSTEM_TIMEOUT=10
```

### Step 3: Buat Helper (Optional)

Buat file `app/Helpers/LogHelper.php`:

```php
<?php

use App\Services\LogSystemService;

if (!function_exists('log_system')) {
    function log_system()
    {
        return app(LogSystemService::class);
    }
}
```

Daftarkan di `composer.json`:

```json
"autoload": {
    "files": [
        "app/Helpers/LogHelper.php"
    ]
}
```

Jalankan: `composer dump-autoload`

### Step 4: Cara Menggunakan

**Di Controller:**

```php
<?php

namespace App\Http\Controllers;

use App\Services\LogSystemService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected $logSystem;

    public function __construct(LogSystemService $logSystem)
    {
        $this->logSystem = $logSystem;
    }

    public function store(Request $request)
    {
        try {
            $user = User::create($request->all());
            
            // Log success
            $this->logSystem->info('user', 'User created successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'created_by' => auth()->id()
            ]);
            
            return response()->json($user, 201);
        } catch (\Exception $e) {
            // Log error
            $this->logSystem->error('user', 'Failed to create user', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'input' => $request->all()
            ]);
            
            return response()->json(['error' => 'Failed to create user'], 500);
        }
    }
}
```

**Menggunakan Helper:**

```php
// Di mana saja dalam aplikasi
log_system()->error('payment', 'Payment failed', [
    'amount' => 100000,
    'gateway' => 'stripe',
    'order_id' => 12345
]);

log_system()->info('auth', 'User logged in');

log_system()->warning('cache', 'Cache miss rate high', [
    'rate' => 75
]);
```

### Step 5: Middleware untuk Auto-Logging (Optional)

Buat middleware `app/Http/Middleware/LogSystemMiddleware.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\LogSystemService;

class LogSystemMiddleware
{
    protected $logSystem;

    public function __construct(LogSystemService $logSystem)
    {
        $this->logSystem = $logSystem;
    }

    public function handle($request, Closure $next)
    {
        $response = $next($request);

        // Log semua request
        $level = $response->status() >= 400 ? 'error' : 'info';
        
        $this->logSystem->log($level, 'http', $request->method() . ' ' . $request->path(), [
            'status' => $response->status(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
        ]);

        return $response;
    }
}
```

Daftarkan di `app/Http/Kernel.php`:

```php
protected $middleware = [
    // ...
    \App\Http\Middleware\LogSystemMiddleware::class,
];
```

---

## 3. PHP CodeIgniter 4

### Step 1: Buat Library

Buat file `app/Libraries/LogSystemClient.php`:

```php
<?php

namespace App\Libraries;

class LogSystemClient
{
    protected $baseUrl;
    protected $domain;
    protected $timeout = 10;

    public function __construct()
    {
        $this->baseUrl = getenv('LOGSYSTEM_URL') ?: 'http://localhost:8080';
        $this->domain = getenv('LOGSYSTEM_DOMAIN') ?: 'myapp.com';
    }

    public function log($level, $category, $message, $context = [])
    {
        $client = \Config\Services::curlrequest();
        
        try {
            $response = $client->post($this->baseUrl . '/api/logs', [
                'headers' => [
                    'X-Domain' => $this->domain,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'level' => $level,
                    'category' => $category,
                    'message' => $message,
                    'context' => $context,
                    'ip_address' => service('request')->getIPAddress(),
                    'url' => current_url(),
                    'method' => service('request')->getMethod(),
                ],
                'timeout' => $this->timeout,
            ]);

            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            log_message('error', 'Failed to send log: ' . $e->getMessage());
            return null;
        }
    }

    public function logBatch(array $logs)
    {
        $client = \Config\Services::curlrequest();
        
        try {
            $response = $client->post($this->baseUrl . '/api/logs/batch', [
                'headers' => [
                    'X-Domain' => $this->domain,
                    'Content-Type' => 'application/json',
                ],
                'json' => ['logs' => $logs],
                'timeout' => $this->timeout,
            ]);

            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            log_message('error', 'Failed to send batch logs: ' . $e->getMessage());
            return null;
        }
    }

    // Shortcut methods
    public function error($category, $message, $context = [])
    {
        return $this->log('error', $category, $message, $context);
    }

    public function warning($category, $message, $context = [])
    {
        return $this->log('warning', $category, $message, $context);
    }

    public function info($category, $message, $context = [])
    {
        return $this->log('info', $category, $message, $context);
    }

    public function debug($category, $message, $context = [])
    {
        return $this->log('debug', $category, $message, $context);
    }
}
```

### Step 2: Konfigurasi

Tambahkan di `.env`:

```env
LOGSYSTEM_URL=http://localhost:8080
LOGSYSTEM_DOMAIN=myapp.com
```

### Step 3: Buat Helper (Optional)

Buat file `app/Helpers/logsystem_helper.php`:

```php
<?php

if (!function_exists('log_system')) {
    function log_system()
    {
        return new \App\Libraries\LogSystemClient();
    }
}
```

Load helper di `app/Config/Autoload.php`:

```php
public $helpers = ['logsystem'];
```

### Step 4: Cara Menggunakan

**Di Controller:**

```php
<?php

namespace App\Controllers;

use App\Libraries\LogSystemClient;

class UserController extends BaseController
{
    protected $logSystem;

    public function __construct()
    {
        $this->logSystem = new LogSystemClient();
    }

    public function create()
    {
        try {
            $data = $this->request->getPost();
            $userId = $this->userModel->insert($data);
            
            // Log success
            $this->logSystem->info('user', 'User created', [
                'user_id' => $userId,
                'email' => $data['email']
            ]);
            
            return $this->response->setJSON(['success' => true]);
        } catch (\Exception $e) {
            // Log error
            $this->logSystem->error('user', 'Failed to create user', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return $this->response->setJSON(['error' => 'Failed'], 500);
        }
    }
}
```

**Menggunakan Helper:**

```php
// Di mana saja
log_system()->error('database', 'Connection failed');
log_system()->info('auth', 'User logged in');
log_system()->warning('cache', 'Cache miss');
```

---

## 4. JavaScript/Node.js

### Step 1: Install Dependencies

```bash
npm install axios
```

### Step 2: Buat File LogSystemClient.js

```javascript
const axios = require('axios');

class LogSystemClient {
    constructor(baseUrl, domain, options = {}) {
        this.baseUrl = baseUrl.replace(/\/$/, '');
        this.domain = domain;
        this.timeout = options.timeout || 10000;
        
        this.client = axios.create({
            baseURL: this.baseUrl,
            timeout: this.timeout,
            headers: {
                'X-Domain': domain,
                'Content-Type': 'application/json'
            }
        });
    }

    async log(level, category, message, context = {}) {
        try {
            const response = await this.client.post('/api/logs', {
                level,
                category,
                message,
                context
            });
            return response.data;
        } catch (error) {
            console.error('Failed to send log:', error.message);
            return null;
        }
    }

    async logBatch(logs) {
        try {
            const response = await this.client.post('/api/logs/batch', {
                logs
            });
            return response.data;
        } catch (error) {
            console.error('Failed to send batch logs:', error.message);
            return null;
        }
    }

    // Shortcut methods
    async emergency(category, message, context = {}) {
        return this.log('emergency', category, message, context);
    }

    async alert(category, message, context = {}) {
        return this.log('alert', category, message, context);
    }

    async critical(category, message, context = {}) {
        return this.log('critical', category, message, context);
    }

    async error(category, message, context = {}) {
        return this.log('error', category, message, context);
    }

    async warning(category, message, context = {}) {
        return this.log('warning', category, message, context);
    }

    async notice(category, message, context = {}) {
        return this.log('notice', category, message, context);
    }

    async info(category, message, context = {}) {
        return this.log('info', category, message, context);
    }

    async debug(category, message, context = {}) {
        return this.log('debug', category, message, context);
    }
}

module.exports = LogSystemClient;
```

### Step 3: Cara Menggunakan

**Basic Usage:**

```javascript
const LogSystemClient = require('./LogSystemClient');

const logger = new LogSystemClient('http://localhost:8080', 'myapp.com');

// Log berbagai level
await logger.error('database', 'Connection failed', {
    host: 'localhost',
    port: 3306,
    error: 'Connection timeout'
});

await logger.info('auth', 'User logged in', {
    userId: 123,
    username: 'john.doe'
});

// Batch logging
await logger.logBatch([
    {
        level: 'info',
        category: 'system',
        message: 'System started'
    },
    {
        level: 'warning',
        category: 'cache',
        message: 'Cache miss rate high'
    }
]);
```

**Express.js Integration:**

```javascript
const express = require('express');
const LogSystemClient = require('./LogSystemClient');

const app = express();
const logger = new LogSystemClient('http://localhost:8080', 'myapp.com');

// Middleware untuk auto-logging
app.use((req, res, next) => {
    const start = Date.now();
    
    res.on('finish', async () => {
        const duration = Date.now() - start;
        const level = res.statusCode >= 400 ? 'error' : 'info';
        
        await logger.log(level, 'http', `${req.method} ${req.path}`, {
            method: req.method,
            url: req.originalUrl,
            status: res.statusCode,
            duration: `${duration}ms`,
            ip: req.ip,
            userAgent: req.get('user-agent')
        });
    });
    
    next();
});

// Error handler
app.use(async (err, req, res, next) => {
    await logger.error('application', err.message, {
        stack: err.stack,
        url: req.originalUrl,
        method: req.method
    });
    
    res.status(500).json({ error: 'Internal Server Error' });
});

app.listen(3000);
```

**Browser/Frontend:**

```javascript
class LogSystemClient {
    constructor(baseUrl, domain) {
        this.baseUrl = baseUrl.replace(/\/$/, '');
        this.domain = domain;
    }

    async log(level, category, message, context = {}) {
        try {
            const response = await fetch(`${this.baseUrl}/api/logs`, {
                method: 'POST',
                headers: {
                    'X-Domain': this.domain,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    level,
                    category,
                    message,
                    context,
                    url: window.location.href
                })
            });

            return await response.json();
        } catch (error) {
            console.error('Failed to send log:', error);
            return null;
        }
    }

    async error(category, message, context = {}) {
        return this.log('error', category, message, context);
    }
}

// Usage
const logger = new LogSystemClient('http://localhost:8080', 'myapp.com');

// Auto log JavaScript errors
window.addEventListener('error', (event) => {
    logger.error('javascript', event.message, {
        filename: event.filename,
        lineno: event.lineno,
        colno: event.colno,
        stack: event.error?.stack
    });
});

// Manual logging
logger.error('api', 'API call failed', {
    endpoint: '/api/users',
    status: 500
});
```

---

## 5. Python

### Step 1: Install Dependencies

```bash
pip install requests
```

### Step 2: Buat File log_system_client.py

```python
import requests
import json
from typing import Dict, List, Optional

class LogSystemClient:
    def __init__(self, base_url: str, domain: str, timeout: int = 10):
        self.base_url = base_url.rstrip('/')
        self.domain = domain
        self.timeout = timeout
        self.headers = {
            'X-Domain': domain,
            'Content-Type': 'application/json'
        }

    def log(self, level: str, category: str, message: str, 
            context: Optional[Dict] = None) -> Optional[Dict]:
        """Send single log"""
        try:
            data = {
                'level': level,
                'category': category,
                'message': message,
                'context': context or {}
            }
            
            response = requests.post(
                f'{self.base_url}/api/logs',
                headers=self.headers,
                json=data,
                timeout=self.timeout
            )
            response.raise_for_status()
            return response.json()
        except Exception as e:
            print(f'Failed to send log: {str(e)}')
            return None

    def log_batch(self, logs: List[Dict]) -> Optional[Dict]:
        """Send multiple logs"""
        try:
            response = requests.post(
                f'{self.base_url}/api/logs/batch',
                headers=self.headers,
                json={'logs': logs},
                timeout=self.timeout
            )
            response.raise_for_status()
            return response.json()
        except Exception as e:
            print(f'Failed to send batch logs: {str(e)}')
            return None

    # Shortcut methods
    def emergency(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('emergency', category, message, context)

    def alert(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('alert', category, message, context)

    def critical(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('critical', category, message, context)

    def error(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('error', category, message, context)

    def warning(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('warning', category, message, context)

    def notice(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('notice', category, message, context)

    def info(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('info', category, message, context)

    def debug(self, category: str, message: str, context: Optional[Dict] = None):
        return self.log('debug', category, message, context)
```

### Step 3: Cara Menggunakan

**Basic Usage:**

```python
from log_system_client import LogSystemClient

# Initialize
logger = LogSystemClient('http://localhost:8080', 'myapp.com')

# Log berbagai level
logger.error('database', 'Connection failed', {
    'host': 'localhost',
    'port': 3306,
    'error': 'Connection timeout'
})

logger.info('auth', 'User logged in', {
    'user_id': 123,
    'username': 'john.doe'
})

# Batch logging
logger.log_batch([
    {
        'level': 'info',
        'category': 'system',
        'message': 'System started'
    },
    {
        'level': 'warning',
        'category': 'cache',
        'message': 'Cache miss rate high'
    }
])
```

**Django Integration:**

Buat file `myapp/log_system.py`:

```python
from django.conf import settings
import requests

class LogSystemClient:
    def __init__(self):
        self.base_url = settings.LOGSYSTEM_URL
        self.domain = settings.LOGSYSTEM_DOMAIN
        self.headers = {
            'X-Domain': self.domain,
            'Content-Type': 'application/json'
        }

    def log(self, level, category, message, context=None, request=None):
        data = {
            'level': level,
            'category': category,
            'message': message,
            'context': context or {}
        }
        
        if request:
            data['ip_address'] = self.get_client_ip(request)
            data['url'] = request.build_absolute_uri()
            data['method'] = request.method
            data['user_agent'] = request.META.get('HTTP_USER_AGENT', '')
            
            if request.user.is_authenticated:
                data['user_id'] = str(request.user.id)
                data['user_email'] = request.user.email
                data['user_name'] = request.user.get_full_name()
        
        try:
            response = requests.post(
                f'{self.base_url}/api/logs',
                headers=self.headers,
                json=data,
                timeout=10
            )
            return response.json()
        except Exception as e:
            print(f'Failed to send log: {str(e)}')
            return None

    def get_client_ip(self, request):
        x_forwarded_for = request.META.get('HTTP_X_FORWARDED_FOR')
        if x_forwarded_for:
            ip = x_forwarded_for.split(',')[0]
        else:
            ip = request.META.get('REMOTE_ADDR')
        return ip

    def error(self, category, message, context=None, request=None):
        return self.log('error', category, message, context, request)

    def info(self, category, message, context=None, request=None):
        return self.log('info', category, message, context, request)

# Singleton instance
log_system = LogSystemClient()
```

Tambahkan di `settings.py`:

```python
LOGSYSTEM_URL = 'http://localhost:8080'
LOGSYSTEM_DOMAIN = 'myapp.com'
```

**Penggunaan di Views:**

```python
from myapp.log_system import log_system

def my_view(request):
    try:
        # Your logic
        result = do_something()
        
        log_system.info('user', 'Action completed', {
            'action': 'do_something',
            'result': result
        }, request)
        
        return JsonResponse({'success': True})
    except Exception as e:
        log_system.error('user', 'Action failed', {
            'error': str(e),
            'action': 'do_something'
        }, request)
        
        return JsonResponse({'error': str(e)}, status=500)
```

**Flask Integration:**

```python
from flask import Flask, request
from log_system_client import LogSystemClient

app = Flask(__name__)
logger = LogSystemClient('http://localhost:8080', 'myapp.com')

@app.before_request
def log_request():
    logger.info('http', f'{request.method} {request.path}', {
        'method': request.method,
        'url': request.url,
        'ip': request.remote_addr
    })

@app.errorhandler(Exception)
def handle_error(error):
    logger.error('application', str(error), {
        'url': request.url,
        'method': request.method,
        'error_type': type(error).__name__
    })
    return {'error': 'Internal Server Error'}, 500
```

---

## 6. Testing

### Test dengan cURL

**Windows (PowerShell):**

```powershell
$headers = @{
    "X-Domain" = "myapp.com"
    "Content-Type" = "application/json"
}

$body = @{
    level = "info"
    category = "test"
    message = "Test log from PowerShell"
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8080/api/logs" -Method Post -Headers $headers -Body $body
```

**Linux/Mac:**

```bash
curl -X POST http://localhost:8080/api/logs \
  -H "X-Domain: myapp.com" \
  -H "Content-Type: application/json" \
  -d '{
    "level": "info",
    "category": "test",
    "message": "Test log from cURL"
  }'
```

### Test dengan Postman

1. Import file `postman_collection.json`
2. Set environment variable:
   - `base_url`: http://localhost:8080
   - `domain`: myapp.com
3. Run collection

### Test Script PHP

```php
<?php
require_once 'LogSystemClient.php';

$logger = new LogSystemClient('http://localhost:8080', 'test.com');

echo "Testing Log System...\n\n";

// Test 1: Send single log
echo "1. Sending single log...\n";
$result = $logger->info('test', 'Test log from script');
echo "Result: " . json_encode($result) . "\n\n";

// Test 2: Send error log
echo "2. Sending error log...\n";
$result = $logger->error('test', 'Test error log', [
    'error_code' => 500,
    'details' => 'This is a test error'
]);
echo "Result: " . json_encode($result) . "\n\n";

// Test 3: Send batch logs
echo "3. Sending batch logs...\n";
$logs = [];
for ($i = 1; $i <= 5; $i++) {
    $logs[] = [
        'level' => 'info',
        'category' => 'test',
        'message' => "Batch log #$i"
    ];
}
$result = $logger->logBatch($logs);
echo "Result: " . json_encode($result) . "\n\n";

echo "Testing completed!\n";
```

---

## Best Practices

### 1. Gunakan Try-Catch

```php
try {
    $logger->error('payment', 'Payment failed');
} catch (Exception $e) {
    // Jangan biarkan logging error menghentikan aplikasi
    error_log('Failed to send log: ' . $e->getMessage());
}
```

### 2. Gunakan Batch untuk Multiple Logs

```php
// ✅ Efficient
$logs = [];
for ($i = 0; $i < 100; $i++) {
    $logs[] = [
        'level' => 'info',
        'category' => 'process',
        'message' => "Step $i completed"
    ];
}
$logger->logBatch($logs);

// ❌ Inefficient
for ($i = 0; $i < 100; $i++) {
    $logger->info('process', "Step $i completed");
}
```

### 3. Jangan Log Sensitive Data

```php
// ❌ JANGAN
$logger->info('auth', 'Login attempt', [
    'username' => $username,
    'password' => $password  // JANGAN!
]);

// ✅ LAKUKAN
$logger->info('auth', 'Login attempt', [
    'username' => $username,
    'ip' => $ip
]);
```

### 4. Gunakan Context yang Berguna

```php
// ❌ Kurang informasi
$logger->error('database', 'Query failed');

// ✅ Informasi lengkap
$logger->error('database', 'Query failed', [
    'query' => $sql,
    'bindings' => $bindings,
    'error' => $e->getMessage(),
    'file' => $e->getFile(),
    'line' => $e->getLine()
]);
```

### 5. Implementasi Async/Queue (Recommended)

```php
// Laravel Queue
dispatch(function() use ($logger, $level, $category, $message) {
    $logger->log($level, $category, $message);
})->onQueue('logs');
```

---

## Troubleshooting

### Error: Connection timeout

**Solusi:**
- Cek apakah log system server running
- Cek firewall/network
- Increase timeout: `$logger->setTimeout(30)`

### Error: 401 Unauthorized

**Solusi:**
- Pastikan header `X-Domain` dikirim
- Cek domain sudah benar

### Error: 403 Forbidden

**Solusi:**
- Aplikasi di-deactivate oleh admin
- Login ke dashboard untuk activate

### Logs tidak muncul di dashboard

**Solusi:**
- Cek response API (status 201 = success)
- Cek filter di dashboard
- Cek database connection

---

**© 2024 Log System Global**

