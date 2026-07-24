<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingHandover extends Model
{
    protected $table = 't_filling_handovers';

    protected $fillable = [
        'filling_id',
        'box_no',
        'jam_kirim',
        'qty',
        'status',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'jam_kirim' => 'datetime',
    ];

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
