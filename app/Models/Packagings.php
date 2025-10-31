<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Packagings extends Model
{
    use SoftDeletes;

    protected $table = 'packagings';
    protected $fillable = ['name', 'type'];
}