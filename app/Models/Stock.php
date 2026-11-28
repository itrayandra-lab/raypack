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
        'company_id',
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

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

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

        if ($this->item_type === 'Product') {
            return $this->belongsTo(Product::class, 'item_id');
        }

        // Produk jadi: item_id = id produk (m_products).
        if ($this->item_type === 'FinishGoodItem') {
            return $this->belongsTo(Product::class, 'item_id');
        }

        if ($this->isProdukJadi()) {
            return $this->belongsTo(ProductionItem::class, 'item_id');
        }

        // Default: IngredientsTechnical
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }

    /**
     * Apakah stok ini barang produksi jadi (ruahan ataupun finish good).
     * FinishGoodItem: Gudang Produk Jadi, ProductionItem: Gudang Ruahan.
     */
    public function isProdukJadi(): bool
    {
        return in_array($this->item_type, ['ProductionItem', 'FinishGoodItem'], true);
    }

    public function getProdukLabelAttribute()
    {
        return $this->buildProdukLabel(true);
    }

    public function getProdukLabelNoNettoAttribute()
    {
        return $this->buildProdukLabel(false);
    }

    /**
     * Status QC yang ditampilkan.
     * - FinishGoodItem (Gudang Produk Jadi): langsung dari sekunder ke gudang
     *   tanpa pengecekan QC gudang, sehingga selalu Release.
     * - ProductionItem (Gudang Ruahan): diambil dari hasil QC sekunder:
     *   diluluskan => Release, dikarantina => Karantina, ditolak => Tolak, tanpa QC => Check QC.
     * - Untuk jenis lain, pakai kolom status_qc.
     */
    public function getQcStatusDisplayAttribute(): string
    {
        if ($this->item_type === 'FinishGoodItem') {
            // Status mengikuti alur QC (Check QC -> Karantina -> Release/Tolak),
            // tetapi tidak membatasi penerimaan maupun pengeluaran stok.
            return $this->status_qc ?? 'Check QC';
        }

        return $this->status_qc ?? 'Check QC';
    }

    /**
     * Apakah stok boleh dikeluarkan manual.
     * Produk jadi: QC sekunder diluluskan. Lainnya: status_qc Release.
     */
    public function canReleaseManually(): bool
    {
        return $this->ignoresQcGate() || $this->qc_status_display === 'Release';
    }

    /** Produk jadi: status QC hanya catatan, tidak menahan stok. */
    public function ignoresQcGate(): bool
    {
        return $this->item_type === 'FinishGoodItem';
    }

    public function getProdukCategoryAttribute(): ?string
    {
        $product = null;

        if ($this->item_type === 'Product') {
            $product = $this->item;
        } elseif ($this->item_type === 'FinishGoodItem') {
            // item_id sudah menunjuk ke m_products
            $product = $this->item;
        } elseif ($this->isProdukJadi()) {
            $product = optional($this->item->production ?? null)->product;
        }

        if (!$product) {
            return $this->isProdukJadi() ? 'Produk tidak ditemukan' : $this->item_category;
        }

        if (!$product->category) {
            return $this->item_category;
        }

        return $product->category->full_name;
    }

    protected function buildProdukLabel(bool $withNetto): string
    {
        $product = null;
        $production = null;

        if ($this->item_type === 'Product') {
            $product = $this->item;
        } elseif ($this->item_type === 'FinishGoodItem') {
            // Nama dari produk, netto dari production item via dus
            $product = $this->item;
            $production = optional($this->productionItem)->production;
        } elseif ($this->isProdukJadi()) {
            $prodItem = $this->item;
            $production = optional($prodItem)->production;
            $product = optional($production)->product;
        } else {
            $product = $this->item;
        }

        if (!$product) {
            return 'Produk tidak ditemukan';
        }

        $brandName = optional($product->brand)->brand_name;
        $productName = $product->name ?? $product->ingredient_name ?? '-';
        $label = $brandName ? "{$brandName} {$productName}" : $productName;

        if ($withNetto && $production && $production->netto) {
            $v = (float) $production->netto;
            $netto = ($v == (int) $v) ? number_format($v, 0, ',', '.') : rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
            $uomSymbol = optional($production->uom)->symbol ?? '';
            $label .= ' ' . $netto . $uomSymbol;
        }

        return $label;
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

    // Relasi produk jadi via dus sekunder (t_sekunder_boxes.stock_id)
    public function sekunderBoxes()
    {
        return $this->hasMany(SekunderBox::class, 'stock_id');
    }

    // Production item sumber stok (null untuk stok manual tanpa dus)
    public function productionItem()
    {
        return $this->hasOneThrough(
            ProductionItem::class,
            SekunderBox::class,
            'stock_id',
            'id',
            'id',
            'production_item_id'
        );
    }

    // Stok berasal dari sekunder (punya dus), bukan input manual
    public function isFromSekunder(): bool
    {
        return $this->sekunderBoxes()->exists();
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

    public function qcPhotos()
    {
        return $this->hasMany(StockQcPhoto::class, 'stock_id')->orderBy('id');
    }

    public function qcInspection()
    {
        return $this->hasOne(MixingQc::class, 'context_id')
            ->where('t_quality_check.context_type', MixingQc::CONTEXT_STOCK);
    }

    /**
     * Item retur barang yang mengacu batch ini (barang diretur ke supplier).
     */
    public function returBarangItems()
    {
        return $this->hasMany(ReturBarangItem::class, 'stock_id');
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

    public function scopeForCompany($query, $companyId)
    {
        // 'all' dipakai Super Admin / IT Raycorp => tidak difilter.
        if (!$companyId || $companyId === 'all') {
            return $query;
        }

        return $query->where('t_stock.company_id', $companyId);
    }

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
