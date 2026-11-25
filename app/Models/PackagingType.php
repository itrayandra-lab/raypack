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
        if ($pt->product) {
            if ($pt->product->brand) {
                $parts[] = strtolower($pt->product->brand->brand_name);
            }
            $parts[] = strtolower($pt->product->name);
        }
        $parts[] = strtolower($pt->package_name);
        if ($pt->netto && $pt->uom) {
            $netto = $pt->netto;
            if (floor($netto) == $netto) $netto = (int) $netto;
            $parts[] = $netto . ' ' . $pt->uom->symbol;
        }
        return implode(' ', $parts);
    }

    /**
     * Cari kemasan berdasarkan nama tampilan (brand + produk + kemasan + netto + satuan + supplier).
     * Setiap kata harus ada (urutan bebas), sehingga "juva stiker 30 ml" menemukan
     * "juva by zap glow sunserum spf 50 pa++++ stiker 30 ml". Dipakai di Gudang, Checking, dan Spesifikasi kemasan.
     */
    public function scopeMatchesDisplay($query, ?string $keyword, string $table = 'm_packaging_type')
    {
        $haystack = "CONCAT_WS(' ',
            (select b.brand_name from m_products pp join m_brand b on b.id = pp.brand_id where pp.id = {$table}.product_id),
            (select pp.name from m_products pp where pp.id = {$table}.product_id),
            {$table}.package_name,
            TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST({$table}.netto AS CHAR))),
            (select u.symbol from m_uom u where u.id = {$table}.uom_id),
            (select s.supplier_name from m_supplier s where s.id = {$table}.supplier_id)
        )";

        foreach (preg_split('/\s+/', trim((string) $keyword), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->whereRaw($haystack . ' like ?', ['%' . $word . '%']);
        }

        return $query;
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
