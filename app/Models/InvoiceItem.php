<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $table = 't_invoice_items';

    protected $fillable = [
        'invoice_id',
        'description',
        'netto',
        'qty',
        'price',
        'subtotal',
    ];

    protected $casts = [
        'netto' => 'decimal:2',
        'qty' => 'decimal:2',
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public static function getDescById($id)
    {
        $item = self::with('invoice.po.category')->find($id);

        if (!$item) {
            return null;
        }

        if ($item->description) {
            return $item->description;
        }

        $po = $item->invoice?->po;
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

        $po = $this->invoice?->po;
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

        if (!$item->relationLoaded('invoice')) {
            $item->load('invoice.po.category');
        }

        $po = $item->invoice?->po;
        if ($po && $po->category && $po->category->code !== 'FG') {
            return $po->category->code;
        }

        return null;
    }
}
