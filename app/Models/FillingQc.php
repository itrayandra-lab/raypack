<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingQc extends Model
{
    protected $table = 't_filling_qc';

    protected $fillable = [
        'filling_id',
        'status',
        'catatan',
        'checked_by',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
