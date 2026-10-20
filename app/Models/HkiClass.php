<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HkiClass extends Model
{
    protected $table = 't_hki_class';

    protected $fillable = [
        'hki_id',
        'class_number',
    ];

    protected $casts = [
        'class_number' => 'integer',
    ];

    public function hki()
    {
        return $this->belongsTo(Hki::class, 'hki_id');
    }
}
