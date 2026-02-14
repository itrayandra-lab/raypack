<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Bpom extends Model
{
    use HasFactory;

    protected $table = 't_bpom';

    protected $fillable = [
        'code',
        'brand_id',
        'request_date',
        'created_by'
    ];

    protected $casts = [
        'request_date' => 'date'
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function products()
    {
        return $this->hasMany(BpomProduct::class, 'bpom_id');
    }

    public function getFormattedRequestDateAttribute()
    {
        return $this->request_date ? $this->request_date->format('d/m/Y') : '-';
    }

    public static function generateCode($brandId)
    {
        $brand = Brand::find($brandId);
        if (!$brand) {
            return null;
        }

        $brandCode = $brand->brand_code;
        $year = date('Y');

        $lastBpom = self::where('brand_id', $brandId)
            ->whereYear('request_date', $year)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastBpom) {
            $parts = explode('/', $lastBpom->code);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('%s/BPOM/%s/%03d', $brandCode, $year, $newNumber);
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeByYear($query, $year)
    {
        return $query->whereYear('request_date', $year);
    }
}
