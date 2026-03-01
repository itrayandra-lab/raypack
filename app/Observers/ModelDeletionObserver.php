<?php

namespace App\Observers;

use App\Helpers\LogSystemHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ModelDeletionObserver
{
    /**
     * Handle the Model "deleted" event.
     * Triggered after a model is successfully deleted
     */
    public function deleted(Model $model): void
    {
        // Log after successful deletion
        $this->logDeletion($model, 'deleted');
    }

    /**
     * Handle the Model "forceDeleted" event.
     * Triggered when soft-deleted model is permanently deleted
     */
    public function forceDeleted(Model $model): void
    {
        // Log permanent deletion
        $this->logDeletion($model, 'force_deleted');
    }

    /**
     * Log deletion activity
     */
    protected function logDeletion(Model $model, string $action): void
    {
        if (method_exists($model, 'shouldLogDeletion') && !$model->shouldLogDeletion()) {
            return;
        }

        $user = Auth::user();
        $modelClass = get_class($model);
        $tableName = $model->getTable();
        $primaryKey = $model->getKeyName();
        $primaryValue = $model->getKey();

        $attributes = $model->getAttributes();
        
        $sensitiveFields = ['password', 'remember_token', 'api_token'];
        
        if (method_exists($model, 'getExcludedDeletionFields')) {
            $sensitiveFields = array_merge($sensitiveFields, $model->getExcludedDeletionFields());
        }
        
        foreach ($sensitiveFields as $field) {
            if (isset($attributes[$field])) {
                $attributes[$field] = '[REDACTED]';
            }
        }

        $logData = [
            'action' => $action,
            'model' => $modelClass,
            'table' => $tableName,
            'primary_key' => $primaryKey,
            'primary_value' => $primaryValue,
            'deleted_data' => $attributes,
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_name' => $user?->name,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->fullUrl(),
            'timestamp' => now()->toDateTimeString(),
        ];

        if (method_exists($model, 'getCustomDeletionLogData')) {
            $logData = array_merge($logData, $model->getCustomDeletionLogData());
        }

        Log::channel('deletion')->warning("Data dihapus dari {$tableName}", $logData);

        try {
           LogSystemHelper::warning(
                'deletion',
                "Data dihapus dari {$tableName}",
                [
                    'action' => $action,
                    'model' => $modelClass,
                    'table' => $tableName,
                    'primary_key' => $primaryKey,
                    'primary_value' => $primaryValue,
                    'deleted_data' => $attributes,
                    'timestamp' => now()->toDateTimeString(),
                ],
                [
                    'user_id' => $user?->id,
                    'user_email' => $user?->email,
                    'user_name' => $user?->name,
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to send deletion log to Log System Global: ' . $e->getMessage());
        }
    }
}
