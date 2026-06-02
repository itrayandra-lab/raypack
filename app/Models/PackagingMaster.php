<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackagingMaster extends Model
{
    protected $table = 'm_packaging_master';

    protected $fillable = [
        'name',
    ];

    /**
     * Get packaging types that use this master name
     */
    public function packagingTypes()
    {
        return $this->hasMany(PackagingType::class, 'package_name', 'name');
    }
}
