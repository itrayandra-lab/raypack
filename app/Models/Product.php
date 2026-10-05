<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $table = 'm_products';

    protected $fillable = [
        'brand_id',
        'category_id',
        'formulation_id',
        'sku_code',
        'name',
        'description',
        'pendaftar_bpom',
        'notification_applicant_company',
        'no_bpom',
        'no_halal',
        'no_kemenkes',
        'bpom_start_date',
        'bpom_end_date',
        'bpom_attachment',
        'halal_start_date',
        'halal_end_date',
        'halal_attachment',
        'kemenkes_start_date',
        'kemenkes_end_date',
        'kemenkes_attachment',
        'status'
    ];

    protected $casts = [
        'bpom_start_date' => 'date',
        'bpom_end_date' => 'date',
        'halal_start_date' => 'date',
        'halal_end_date' => 'date',
        'kemenkes_start_date' => 'date',
        'kemenkes_end_date' => 'date',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function formulation()
    {
        return $this->belongsTo(Formula::class , 'formulation_id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function productHistories()
    {
        return $this->hasMany(ProductHistory::class, 'product_id');
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'active' => '<i class="fa fa-check-circle"></i> Aktif',
            'inactive' => '<i class="fa fa-pause-circle"></i> Tidak Aktif',
            'discontinued' => '<i class="fa fa-times-circle"></i> Dihentikan',
            'menunggu' => '<i class="fa fa-clock-o"></i> Menunggu',
            'Draft' => '<i class="fa fa-file-text-o"></i> Draft',
            'Proses BPOM' => '<i class="fa fa-spinner fa-spin"></i> Proses BPOM',
            'Selesai BPOM' => '<i class="fa fa-check-square-o"></i> Selesai BPOM'
        ];

        return $labels[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'active' => 'badge-success',
            'inactive' => 'badge-warning',
            'discontinued' => 'badge-danger',
            'menunggu' => 'badge-info',
            'Draft' => 'badge-secondary',
            'Proses BPOM' => 'badge-warning',
            'Selesai BPOM' => 'badge-success'
        ];

        return $colors[$this->status] ?? 'badge-secondary';
    }

    public function getVariantsDisplayAttribute()
    {
        return $this->variants->map(function ($variant) {
            return $variant->formatted_netto . ' ' . $variant->uom->symbol;
        })->implode(', ');
    }
}