<?php

namespace App\Observers;

use App\Helpers\LogSystemHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ModelCreationObserver
{
    /**
     * Handle the Model "created" event.
     * Triggered after a model is successfully created
     */
    public function created(Model $model): void
    {
        $this->logCreation($model);
    }

    /**
     * Log creation activity
     */
    protected function logCreation(Model $model): void
    {
        if (method_exists($model, 'shouldLogCreation') && !$model->shouldLogCreation()) {
            return;
        }

        $user = Auth::user();
        $modelClass = get_class($model);
        $tableName = $model->getTable();
        $primaryKey = $model->getKeyName();
        $primaryValue = $model->getKey();

        $attributes = $model->getAttributes();

        $sensitiveFields = ['password', 'remember_token', 'api_token'];

        if (method_exists($model, 'getExcludedCreationFields')) {
            $sensitiveFields = array_merge($sensitiveFields, $model->getExcludedCreationFields());
        }

        foreach ($sensitiveFields as $field) {
            if (isset($attributes[$field])) {
                $attributes[$field] = '[REDACTED]';
            }
        }

        $logData = [
            'action' => 'created',
            'model' => $modelClass,
            'table' => $tableName,
            'primary_key' => $primaryKey,
            'primary_value' => $primaryValue,
            'created_data' => $attributes,
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_name' => $user?->name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->fullUrl(),
            'timestamp' => now()->toDateTimeString(),
        ];

        if (method_exists($model, 'getCustomCreationLogData')) {
            $logData = array_merge($logData, $model->getCustomCreationLogData());
        }

        Log::channel('creation')->info("Data dibuat di {$tableName}", $logData);

        try {
            LogSystemHelper::info(
                'creation',
                "Data dibuat di {$tableName}",
                [
                    'action' => 'created',
                    'model' => $modelClass,
                    'table' => $tableName,
                    'primary_key' => $primaryKey,
                    'primary_value' => $primaryValue,
                    'created_data' => $attributes,
                    'timestamp' => now()->toDateTimeString(),
                ],
                [
                    'user_id' => $user?->id,
                    'user_email' => $user?->email,
                    'user_name' => $user?->name,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to send creation log to Log System Global: ' . $e->getMessage());
        }
    }
}
