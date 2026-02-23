<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BpomProduct extends Model
{
    use HasFactory;

    protected $table = 't_bpom_product';

    protected $fillable = [
        'bpom_id',
        'formula_id',
        'product_name',
        'product_form',
        'product_color'
    ];

    public function bpom()
    {
        return $this->belongsTo(Bpom::class, 'bpom_id');
    }

    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function packagingTypes()
    {
        return $this->belongsToMany(
            PackagingType::class,
            't_bpom_product_packaging',
            'product_id',
            'packaging_type_id'
        )->withTimestamps();
    }

    public function nettos()
    {
        return $this->hasMany(BpomProductNetto::class, 'product_id');
    }

    public function getFormattedNettoAttribute()
    {
        $nettos = $this->nettos()->with('uom')->get();
        if ($nettos->count() > 0) {
            return $nettos->map(function($netto) {
                return $netto->formatted_netto;
            })->implode(', ');
        }
        return '-';
    }

    public function getFormattedPackagingAttribute()
    {
        $packagings = $this->packagingTypes;
        if ($packagings->count() > 0) {
            return $packagings->pluck('package_name')->implode(', ');
        }
        return '-';
    }
}
