<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperationActivity extends Model
{
    protected $table = 't_operation_activities';

    protected $fillable = [
        'context_type',
        'context_id',
        'activity',
        'status',
        'note',
        'created_by',
        'updated_by',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function context()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
