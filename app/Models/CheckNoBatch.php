<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckNoBatch extends Model
{
    protected $table = 'check_no_batches';

    protected $fillable = [
        'batch_code',
    ];
}
