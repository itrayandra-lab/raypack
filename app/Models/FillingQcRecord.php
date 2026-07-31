<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingQcRecord extends Model
{
    protected $table = 't_filling_qc_record';

    protected $fillable = [
        'filling_id',
        'qc_round',
        'checked_by',
        'status',
        'catatan',
        'sampling_data',
        'checked_at',
    ];

    protected $casts = [
        'sampling_data' => 'array',
        'checked_at' => 'datetime',
        'qc_round' => 'integer',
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
