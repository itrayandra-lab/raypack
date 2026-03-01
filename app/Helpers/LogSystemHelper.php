<?php

namespace App\Helpers;

use App\Jobs\SendLogToSystemJob;
use Illuminate\Support\Facades\Log;

class LogSystemHelper
{
    /**
     * Get base URL from environment or use default
     */
    private static function getBaseUrl()
    {
        return env('LOG_SYSTEM_URL', 'http://localhost:8080');
    }

    /**
     * Get domain from environment or use default
     */
    private static function getDomain()
    {
        return env('LOG_SYSTEM_DOMAIN', 'erp.rayandra.com');
    }

    /**
     * Check if Log System is enabled
     */
    private static function isEnabled()
    {
        return env('LOG_SYSTEM_ENABLED', false);
    }

    /**
     * Send log to Log System Global using Queue (non-blocking)
     */
    public static function send($level, $category, $message, $context = [], $userData = [])
    {
        // Skip if disabled
        if (!self::isEnabled()) {
            return false;
        }

        try {
            $logData = [
                'level' => $level,
                'category' => $category,
                'message' => $message,
            ];

            // Add context if provided
            if (!empty($context)) {
                $logData['context'] = $context;
            }

            // Add user data if provided
            if (!empty($userData)) {
                $logData['user_id'] = $userData['user_id'] ?? null;
                $logData['user_email'] = $userData['user_email'] ?? null;
                $logData['user_name'] = $userData['user_name'] ?? null;
            }

            // Add request info
            $logData['ip_address'] = request()->ip();
            $logData['user_agent'] = request()->userAgent();
            $logData['url'] = request()->fullUrl();
            $logData['method'] = request()->method();

            // Dispatch job to queue (non-blocking)
            SendLogToSystemJob::dispatch($logData, self::getBaseUrl(), self::getDomain());

            return true;
        } catch (\Exception $e) {
            // Fallback to local log if queue dispatch fails
            Log::channel('stack')->log($level, $message, array_merge($context, $userData));
            return false;
        }
    }

    /**
     * Quick methods for common log levels
     */
    public static function emergency($category, $message, $context = [], $userData = [])
    {
        return self::send('emergency', $category, $message, $context, $userData);
    }

    public static function alert($category, $message, $context = [], $userData = [])
    {
        return self::send('alert', $category, $message, $context, $userData);
    }

    public static function critical($category, $message, $context = [], $userData = [])
    {
        return self::send('critical', $category, $message, $context, $userData);
    }

    public static function error($category, $message, $context = [], $userData = [])
    {
        return self::send('error', $category, $message, $context, $userData);
    }

    public static function warning($category, $message, $context = [], $userData = [])
    {
        return self::send('warning', $category, $message, $context, $userData);
    }

    public static function notice($category, $message, $context = [], $userData = [])
    {
        return self::send('notice', $category, $message, $context, $userData);
    }

    public static function info($category, $message, $context = [], $userData = [])
    {
        return self::send('info', $category, $message, $context, $userData);
    }

    public static function debug($category, $message, $context = [], $userData = [])
    {
        return self::send('debug', $category, $message, $context, $userData);
    }
}
