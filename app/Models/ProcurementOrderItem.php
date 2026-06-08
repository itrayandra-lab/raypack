<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcurementOrderItem extends Model
{
    protected $table = 't_procurement_order_item';

    protected $fillable = [
        'procurement_order_id', 'purchase_request_item_id',
        'item_type', 'item_id', 'item_name',
        'quantity', 'qty_received', 'uom_id',
        'converter_id', 'currency_code', 'kurs',
        'price_foreign', 'price_idr',
        'idr_result', 'discount_percent', 'total_price', 'note',
    ];

    protected $casts = [
        'quantity'         => 'decimal:4',
        'qty_received'     => 'decimal:4',
        'kurs'             => 'decimal:4',
        'price_foreign'    => 'decimal:4',
        'price_idr'        => 'decimal:2',
        'idr_result'       => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'total_price'      => 'decimal:2',
    ];

    public function procurementOrder()
    {
        return $this->belongsTo(ProcurementOrder::class, 'procurement_order_id');
    }

    public function purchaseRequestItem()
    {
        return $this->belongsTo(PurchaseRequestItem::class, 'purchase_request_item_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function converter()
    {
        return $this->belongsTo(Converter::class, 'converter_id');
    }

    /**
     * Relationship ke IngredientsTechnical (item_id = m_ingredients_technical.id)
     */
    public function ingredientTechnical()
    {
        return $this->belongsTo(IngredientsTechnical::class, 'item_id');
    }

    /**
     * Relationship untuk IngredientMaster (ketika item_type = INGREDIENT)
     */
    public function ingredientMaster()
    {
        return $this->belongsTo(IngredientMaster::class, 'item_id');
    }

    /**
     * Relationship untuk PackagingType (ketika item_type = PACKAGING)
     */
    public function packagingType()
    {
        return $this->belongsTo(PackagingType::class, 'item_id');
    }

    // Hitung idr_result dan total_price
    public static function calcTotals(array $data): array
    {
        $kurs          = (float) ($data['kurs'] ?? 1);
        $priceForeing  = (float) ($data['price_foreign'] ?? 0);
        $priceIdr      = (float) ($data['price_idr'] ?? 0);
        $qty           = (float) ($data['quantity'] ?? 1);
        $disc          = (float) ($data['discount_percent'] ?? 0);

        $idrResult = round(($kurs * $priceForeing) + $priceIdr, 2);
        $total     = round($idrResult * $qty * (1 - $disc / 100), 2);

        return ['idr_result' => $idrResult, 'total_price' => $total];
    }
}
