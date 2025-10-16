<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FunctionMaterial extends Model
{
    use HasFactory;

    protected $table = 'function_materials';
    protected $fillable = [
        'id',
        'name',
    ];
}
