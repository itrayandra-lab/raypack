<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class SampleDelivery extends Model
{
    use HasFactory;

    protected $table = 't_sample_delivery';

    protected $fillable = [
        'sj_no',
        'delivery_date',
        'customer_id',
        'sender_id',
        'receiver_name',
        'delivery_address',
        'status_delivery'
    ];

    protected $casts = [
        'delivery_date' => 'date'
    ];

    // Relationships
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function sender()
    {
        return $this->belongsTo(Employee::class, 'sender_id');
    }

    public function items()
    {
        return $this->hasMany(SampleDeliveryItem::class, 'delivery_id');
    }

    // Accessors
    public function getStatusLabelAttribute()
    {
        $labels = [
            'draft' => 'Draft',
            'sent' => 'Terkirim',
            'received' => 'Diterima',
            'revision' => 'Revisi',
            'cancelled' => 'Dibatalkan'
        ];

        return $labels[$this->status_delivery] ?? $this->status_delivery;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'draft' => 'badge-secondary',
            'sent' => 'badge-info',
            'received' => 'badge-success',
            'revision' => 'badge-warning',
            'cancelled' => 'badge-danger'
        ];

        return $colors[$this->status_delivery] ?? 'badge-secondary';
    }

    public function getFormattedDeliveryDateAttribute()
    {
        return $this->delivery_date ? $this->delivery_date->format('d/m/Y') : '-';
    }

    // Static methods
    public static function generateSjNo($deliveryDate = null)
    {
        $date = $deliveryDate ? Carbon::parse($deliveryDate) : Carbon::now();
        $currentYear = $date->year;
        $dateFormat = $date->format('dmy');
        
        $lastNumber = (int) self::whereYear('created_at', $currentYear)
                           ->where('sj_no', 'like', '%/SJ/%')
                           ->selectRaw("MAX(CAST(SUBSTRING_INDEX(sj_no, '/', 1) AS UNSIGNED)) AS max_seq")
                           ->value('max_seq');

        $newNumber = $lastNumber + 1;

        return str_pad($newNumber, 3, '0', STR_PAD_LEFT) . '/SJ/' . $dateFormat;
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status_delivery', $status);
    }

    public function scopeByCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }
}