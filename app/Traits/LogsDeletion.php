<?php

namespace App\Traits;

trait LogsDeletion
{
    /**
     * Determine if this model should log deletions
     * Override this method in your model to disable logging
     */
    public function shouldLogDeletion(): bool
    {
        return true;
    }

    /**
     * Get custom deletion log data
     * Override this method to add custom fields to deletion log
     */
    public function getCustomDeletionLogData(): array
    {
        return [];
    }

    /**
     * Get fields to exclude from deletion log
     * Override this method to exclude specific fields
     */
    public function getExcludedDeletionFields(): array
    {
        return [];
    }
}
