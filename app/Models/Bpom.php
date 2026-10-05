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

    public static function generateCode($brandId, $year = null)
    {
        $brand = Brand::find($brandId);
        if (!$brand) {
            return null;
        }

        $brandCode = $brand->brand_code;
        $year = $year ? (int) $year : (int) date('Y');

        $prefix = $brandCode . '/BPOM/' . $year . '/';

        $lastBpom = self::where('code', 'like', $prefix . '%')
            ->orderByRaw('CAST(SUBSTRING_INDEX(code, "/", -1) AS UNSIGNED) DESC')
            ->first();

        $newNumber = $lastBpom ? ((int) basename($lastBpom->code) + 1) : 1;

        return sprintf('%s%03d', $prefix, $newNumber);
    }

    public static function createWithUniqueCode(array $attributes)
    {
        $brandId = $attributes['brand_id'] ?? null;
        $year = isset($attributes['request_date'])
            ? (int) Carbon::parse($attributes['request_date'])->year
            : (int) date('Y');

        for ($i = 0; $i < 5; $i++) {
            $attributes['code'] = self::generateCode($brandId, $year);
            try {
                return self::create($attributes);
            } catch (\Illuminate\Database\QueryException $e) {
                $sqlState = $e->errorInfo[1] ?? null;
                if ($sqlState !== 1062) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat kode BPOM yang unik, silakan coba lagi.');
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
