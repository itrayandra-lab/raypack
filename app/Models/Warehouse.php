<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $table = 'm_warehouse';
    
    protected $fillable = [
        'wh_name',
        'code_wh',
        'type',
        'location',
        'description',
        'status'
    ];
}
