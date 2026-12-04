<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $table = 't_purchase_orders_items';

    protected $fillable = [
        'purchase_orders_id', 
        'product_id',
        'brand_id',
        'item_type',
        'item_id',
        'netto',
        'uom_id',
        'formula_id',
        'description',
        'qty',
        'price_per_qty',
        'currency_rate',
        'notes',
        'status_notif',
        'status_verif',
        'na_number',
        'no_halal',
        'no_kemenkes',
        'manufacture_id',
        'notification_applicant_company',
        'status_pembayaran',
        'status_harga',
        'status_po_ingredient',
        'status_po_packaging',
        'is_scaleup',
    ];

    protected $casts = [
        'qty' => 'decimal:3',
        'netto' => 'decimal:3',
        'price_per_qty' => 'decimal:2',
        'currency_rate' => 'decimal:2',
        'item_id' => 'integer',
        'brand_id' => 'integer',
    ];

    /**
     * Relasi ke Header Purchase Order.
     */
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_orders_id');
    }

    /**
     * Relasi ke Master Produk.
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Relasi ke Master Brand.
     */
    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Relasi ke Master Satuan (UOM).
     */
    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    /**
     * Baris surat jalan yang berasal dari item PO ini.
     */
    public function deliveryNoteItems()
    {
        return $this->hasMany(DeliveryNoteItem::class, 'po_item_id');
    }

    /**
     * Relasi ke Formula Teknis.
     */
    public function formula()
    {
        return $this->belongsTo(Formula::class, 'formula_id');
    }

    /**
     * Relasi ke IngredientsTechnical (item_type = INGREDIENT)
     */
    public function ingredient()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }

    /**
     * Relasi ke PackagingType (item_type = PACKAGING)
     */
    public function packaging()
    {
        return $this->belongsTo(PackagingType::class, 'item_id');
    }

    /**
     * Get the item model polymorphically.
     */
    public function getItemModelAttribute()
    {
        return match ($this->item_type) {
            'INGREDIENT' => $this->ingredient,
            'PACKAGING'  => $this->packaging,
            default      => $this->product,
        };
    }

    /**
     * Relasi ke Atribut Status Verifikasi.
     */
    public function statusVerifAttribute()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'status_verif');
    }

    /**
     * Relasi ke Atribut Status Notifikasi.
     */
    public function statusNotifAttribute()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'status_notif');
    }

    /**
     * Relasi ke Company (Notif Akun / Manufaktur).
     */
    public function manufacture()
    {
        return $this->belongsTo(\App\Models\Company::class, 'manufacture_id');
    }

    /**
     * Relasi ke PpicMaterialCheck (cek bahan baku per item PO).
     */
    public function materialChecks()
    {
        return $this->hasMany(\App\Models\PpicMaterialCheck::class, 'po_item_id');
    }

    /**
     * Relasi ke log perubahan formula saat verifikasi.
     */
    public function verificationLogs()
    {
        return $this->hasMany(FormulaVerificationLog::class, 'purchase_order_item_id')->orderByDesc('id');
    }

    public static function getDescById($id)
    {
        $item = self::with('purchaseOrder.category')->find($id);

        if (!$item) {
            return null;
        }

        if ($item->description) {
            return $item->description;
        }

        $po = $item->purchaseOrder;
        if ($po && $po->category && $po->category->code !== 'FG') {
            return $po->category->code;
        }

        return null;
    }

    public function getDisplayDescriptionAttribute()
    {
        if ($this->description) {
            return $this->description;
        }

        $po = $this->purchaseOrder;
        if ($po && $po->category && $po->category->code !== 'FG') {
            return $po->category->code;
        }

        return null;
    }

    public static function getDisplayDescriptionByItem($item): ?string
    {
        if ($item->description) {
            return $item->description;
        }

        $po = $item->relationLoaded('purchaseOrder') ? $item->purchaseOrder : $item->purchaseOrder()->with('category')->first();
        if ($po && $po->category && $po->category->code !== 'FG') {
            return $po->category->code;
        }

        return null;
    }
}