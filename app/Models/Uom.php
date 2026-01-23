<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Uom extends Model
{
    use HasFactory;

    protected $table = 'm_uom';

    protected $fillable = [
        'name',
        'symbol',
        'description'
    ];

    public function productVariants()
    {
        return $this->hasMany(ProductVariant::class, 'uom_id');
    }
}