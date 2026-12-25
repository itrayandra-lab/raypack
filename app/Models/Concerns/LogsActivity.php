<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

// Mencatat siapa membuat, mengubah, atau menghapus data. Hanya untuk aksi user yang sudah login.
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($model) => $model->logActivity('dibuat'));
        static::updated(fn ($model) => $model->logActivity('diubah'));
        static::deleted(fn ($model) => $model->logActivity('dihapus'));
    }

    // Untuk perubahan yang tidak memicu event model, mis. peran user atau item quotation.
    public function logChange(string $field, string $old, string $new): void
    {
        $user = auth()->user();
        if ($user && $old !== $new) {
            ActivityLog::create([
                'user_id' => $user->id, 'user_name' => $user->name, 'action' => 'diubah',
                'subject_type' => class_basename($this), 'subject_id' => $this->getKey(),
                'label' => mb_substr($this->activityLabel(), 0, 200), 'changes' => [$field => [$old, $new]],
            ]);
        }
    }

    protected function logActivity(string $action): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }
        $changes = null;
        if ($action === 'diubah') {
            $changes = collect($this->getChanges())
                ->except(['updated_at', 'created_at', 'password', 'remember_token'])
                ->map(fn ($new, $key) => [(string) ($this->getRawOriginal($key) ?? ''), (string) ($new ?? '')])->all();
            if ($this->wasChanged('password')) {
                $changes['password'] = ['••••', 'diganti'];
            }
            // Status jatuh tempo berubah sendiri saat halaman dibuka, bukan perbuatan user.
            if (array_keys($changes) === ['payment_status'] && $changes['payment_status'][1] === 'OVERDUE') {
                return;
            }
            if ($changes === []) {
                return;
            }
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'action' => $action,
            'subject_type' => class_basename($this),
            'subject_id' => $this->getKey(),
            'label' => mb_substr($this->activityLabel(), 0, 200),
            'changes' => $changes,
        ]);
    }

    protected function activityLabel(): string
    {
        foreach (['invoice_number', 'quote_number', 'po_number', 'po_supplier_number', 'do_number', 'name', 'sku', 'label', 'description', 'reason', 'key'] as $field) {
            if (filled($this->{$field} ?? null)) {
                return (string) $this->{$field};
            }
        }

        return '#'.$this->getKey();
    }
}
