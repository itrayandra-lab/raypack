<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingCatatan extends Model
{
    protected $table = 't_mixing_catatan';

    protected $fillable = [
        'mixing_id',
        'note',
        'created_by',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'mixing_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
