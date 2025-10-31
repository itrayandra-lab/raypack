<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pic extends Model
{
    use SoftDeletes;

    protected $table = 'pics';

    protected $fillable = ['name', 'email', 'greeting'];

    public function picDetails()
    {
        return $this->hasMany(PicDetail::class);
    }
}
