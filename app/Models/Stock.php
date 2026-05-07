<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Stock extends Model
{
    use SoftDeletes;
    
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
        'original_uom_id',
        'converted_uom_id',
        'original_qty',
        'converted_qty',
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
        'qty_total'     => 'decimal:3',
        'qty_available' => 'decimal:3',
        'qty_reserved'  => 'decimal:3',
        'original_qty'  => 'decimal:3',
        'converted_qty' => 'decimal:3',
        'status_qc'     => 'string',
        'date_in'       => 'date',
        'expiry_date'   => 'date',
        'last_updated'  => 'datetime',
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
        // Relasi dinamis berdasarkan item_type
        if ($this->item_type === 'PackagingType') {
            return $this->belongsTo(PackagingType::class, 'item_id');
        }
        
        // Default: IngredientsTechnical
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }
    
    // Relasi spesifik untuk ingredient
    public function ingredientTechnical()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }
    
    // Relasi spesifik untuk packaging
    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class, 'item_id');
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

    public function originalUom()
    {
        return $this->belongsTo(Uom::class, 'original_uom_id');
    }

    public function convertedUom()
    {
        return $this->belongsTo(Uom::class, 'converted_uom_id');
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * Get qty_total converted back to display unit (kg, L, etc)
     * Database stores in lowest unit (gram, ml), this converts back for display
     */
    public function getQtyTotalDisplayAttribute(): float
    {
        if (!$this->uom) {
            return $this->qty_total;
        }

        $converter = app(\App\Helpers\UnitConverter::class);
        return $converter->fromLowest($this->qty_total, $this->uom->symbol);
    }

    /**
     * Get qty_available converted back to display unit
     */
    public function getQtyAvailableDisplayAttribute(): float
    {
        if (!$this->uom) {
            return $this->qty_available;
        }

        $converter = app(\App\Helpers\UnitConverter::class);
        return $converter->fromLowest($this->qty_available, $this->uom->symbol);
    }

    /**
     * Get qty_reserved converted back to display unit
     */
    public function getQtyReservedDisplayAttribute(): float
    {
        if (!$this->uom) {
            return $this->qty_reserved;
        }

        $converter = app(\App\Helpers\UnitConverter::class);
        return $converter->fromLowest($this->qty_reserved, $this->uom->symbol);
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
