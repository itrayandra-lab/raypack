<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PackagingType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'm_packaging_type';

    protected $fillable = [
        'package_name',
        'material',
        'material_id',
        'product_id',
        'item',
        'image',
        'supplier_id',
        'netto',
        'uom_id',
        'type',
        'is_active',
    ];

    public function setPackageNameAttribute($value)
    {
        $this->attributes['package_name'] = ucwords(strtolower($value));
    }

    public function materialRelation()
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class, 'uom_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public static function formatDisplayName($pt): string
    {
        $parts = [];
        if ($pt->product && $pt->product->brand) {
            $parts[] = strtolower($pt->product->brand->brand_name);
        }
        $parts[] = strtolower($pt->package_name);
        if ($pt->product) {
            $parts[] = strtolower($pt->product->name);
        }
        if ($pt->netto && $pt->uom) {
            $netto = $pt->netto;
            if (floor($netto) == $netto) $netto = (int) $netto;
            $parts[] = $netto . ' ' . $pt->uom->symbol;
        }
        if ($pt->supplier) {
            $parts[] = strtolower($pt->supplier->supplier_name);
        }
        return implode(' ', $parts);
    }

    public function getFullNameAttribute(): string
    {
        return static::formatDisplayName($this);
    }

    public static function search(string $keyword = '', array $options = []): array
    {
        $limit  = $options['limit'] ?? 10;
        $page   = $options['page'] ?? 1;
        $offset = ($page - 1) * $limit;
        $loadRelations = $options['load_relations'] ?? true;

        $query = static::where('is_active', true);
        if ($loadRelations) {
            $query->with(['supplier', 'product.brand', 'uom']);
        }

        if (!empty($options['exclude_types'])) {
            $query->whereNotIn('type', (array) $options['exclude_types']);
        }
 
        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('package_name', 'like', "%{$keyword}%")
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$keyword}%"))
                  ->orWhereHas('supplier', fn($sq) => $sq->where('supplier_name', 'like', "%{$keyword}%"))
                  ->orWhereHas('product.brand', fn($bq) => $bq->where('brand_name', 'like', "%{$keyword}%"))
                  ->orWhereHas('uom', fn($uq) => $uq->where('symbol', 'like', "%{$keyword}%")->orWhere('name', 'like', "%{$keyword}%"))
                  ->orWhere('netto', 'like', "%{$keyword}%");
            });
        }

        if (!empty($options['order_by'])) {
            $query->orderBy($options['order_by']);
        }

        $total = $query->count();
        $items = $query->limit($limit)->offset($offset)->get();

        return [
            'results' => $items->map(fn($pt) => [
                'id'            => $pt->id,
                'text'          => static::formatDisplayName($pt),
                'supplier_id'   => $pt->supplier_id,
                'supplier_name' => $pt->supplier?->supplier_name,
            ]),
            'pagination' => [
                'more' => ($offset + $limit) < $total,
            ],
        ];
    }
}
