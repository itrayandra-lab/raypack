<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class SampleAccBpomRequest extends Model
{
    use HasFactory;

    protected $table = 't_sample_acc_bpom_request';

    protected $fillable = [
        'request_date',
        'formula_id',
        'bpom_brand_name',
        'bpom_product_name',
        'bpom_packaging_type',
        'product_knowledge_file',
        'additional_note',
        'status_acc',
        'created_by'
    ];

    protected $casts = [
        'request_date' => 'date'
    ];

    // Relationships
    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function nettoDetails()
    {
        return $this->hasMany(SampleAccBpomRequestNetto::class, 'bpom_request_id');
    }

    // Accessors
    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Menunggu',
            'accepted' => 'Diterima',
            'revision_needed' => 'Perlu Revisi'
        ];

        return $labels[$this->status_acc] ?? $this->status_acc;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'pending' => 'badge-warning',
            'accepted' => 'badge-success',
            'revision_needed' => 'badge-danger'
        ];

        return $colors[$this->status_acc] ?? 'badge-secondary';
    }

    public function getFormattedRequestDateAttribute()
    {
        return $this->request_date ? $this->request_date->format('d/m/Y') : '-';
    }

    public function getFormattedNettoAttribute()
    {
        $nettos = $this->nettoDetails()->with('uom')->get();
        if ($nettos->count() > 0) {
            return $nettos->map(function($netto) {
                return $netto->formatted_netto;
            })->implode(', ');
        }
        return '-';
    }

    public function getNettoSummaryAttribute()
    {
        $count = $this->nettoDetails()->count();
        if ($count === 0) return 'Belum ada netto';
        if ($count === 1) return '1 varian netto';
        return $count . ' varian netto';
    }

    // Static methods
    public static function generateRequestNo()
    {
        $date = Carbon::now();
        $year = $date->format('Y');
        $month = $date->format('m');
        
        // Format: ACC/YYYY/MM/XXX
        $prefix = "ACC/{$year}/{$month}/";
        
        // Get last number for this month
        $lastRequest = self::whereYear('created_at', $year)
                          ->whereMonth('created_at', $month)
                          ->orderBy('id', 'desc')
                          ->first();
        
        if ($lastRequest) {
            $lastNumber = (int) substr($lastRequest->id, -3);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return $prefix . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status_acc', $status);
    }

    public function scopeByCreator($query, $userId)
    {
        return $query->where('created_by', $userId);
    }
}