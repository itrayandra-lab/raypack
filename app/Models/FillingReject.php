<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FillingReject extends Model
{
    protected $table = 't_filling_rejects';

    protected $fillable = [
        'filling_id',
        'kemasan_name',
        'qty',
        'notes',
    ];

    public function filling()
    {
        return $this->belongsTo(Filling::class, 'filling_id');
    }
}
