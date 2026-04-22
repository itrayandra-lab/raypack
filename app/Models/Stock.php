<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    protected $table = 't_stock';

    protected $fillable = [
        'batch_number',
        'item_type',
        'item_id',
        'supplier_id',
        'warehouse_id',
        'warehouses_category',
        'item_category',
        'uom_id',
        'date_in',
        'expiry_date',
        'qty_total',
        'qty_available',
        'qty_reserved',
        'status_qc',
        'coa_id',
        'po_reference',
        'note',
        'last_updated',
        'created_by',
    ];

    protected $casts = [
        'qty_total'    => 'decimal:3',
        'qty_available' => 'decimal:3',
        'qty_reserved' => 'decimal:3',
        'status_qc'    => 'string',
        'date_in'      => 'date',
        'expiry_date'  => 'date',
        'last_updated' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function item()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'stock_id');
    }

    public function reserves()
    {
        return $this->hasMany(StockReserve::class, 'stock_id');
    }

    public function coa()
    {
        return $this->hasOne(StockCoa::class, 'stock_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeRelease($query)
    {
        return $query->where('status_qc', 'Release');
    }

    public function scopeCheckQc($query)
    {
        return $query->where('status_qc', 'Check QC');
    }

    public function scopeByWarehouseCategory($query, string $category)
    {
        return $query->where('warehouses_category', $category);
    }

    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->whereNotNull('expiry_date')
                     ->where('expiry_date', '<=', Carbon::today()->addDays($days))
                     ->where('expiry_date', '>=', Carbon::today());
    }
}
