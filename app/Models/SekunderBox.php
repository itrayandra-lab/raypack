<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SekunderBox extends Model
{
    protected $table = 't_sekunder_boxes';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    protected $fillable = [
        'uuid',
        'secondary_job_id',
        'production_item_id',
        'stock_id',
        'returned_at',
        'return_reason',
        'returned_by',
        'returned_from_status',
        'needs_reprint',
        'last_printed_at',
        'box_code',
        'batch_number',
        'product_name',
        'total_units',
        'packaging_type',
        'units_per_inner_box',
        'inner_box_quantity',
        'outgoing_quantity',
        'box_number',
        'remarks',
        'qc_status',
        'warehouse_status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'uuid'                => 'string',
        'returned_at'         => 'datetime',
        'last_printed_at'     => 'datetime',
        'needs_reprint'       => 'boolean',
        'total_units'         => 'float',
        'units_per_inner_box' => 'integer',
        'inner_box_quantity'  => 'integer',
        'outgoing_quantity'   => 'float',
        'box_number'          => 'integer',
    ];

    public function sekunderJob()
    {
        return $this->belongsTo(SekunderJob::class, 'secondary_job_id');
    }

    public function productionItem()
    {
        return $this->belongsTo(ProductionItem::class, 'production_item_id');
    }

    // Stok GPJ tempat dus masuk (terisi saat diterima).
    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function returnedBy()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function getWarehouseStatusLabelAttribute(): string
    {
        return [
            'draft'        => 'Draft',
            'dikirim'      => 'Dikirim',
            'diterima'     => 'Diterima',
            'dikeluarkan'  => 'Dikeluarkan',
            'dikembalikan' => 'Return',
        ][$this->warehouse_status] ?? ucfirst((string) $this->warehouse_status);
    }

    public function getWarehouseStatusBadgeAttribute(): string
    {
        return [
            'draft'        => 'label-default',
            'dikirim'      => 'label-primary',
            'diterima'     => 'label-success',
            'dikeluarkan'  => 'label-danger',
            'dikembalikan' => 'label-warning',
        ][$this->warehouse_status] ?? 'label-default';
    }

    public function getQtySisaAttribute(): float
    {
        return (float) $this->total_units - (float) $this->outgoing_quantity;
    }

    public function getIsLunasAttribute(): bool
    {
        return $this->qty_sisa <= 0;
    }

    public function getPackagingTypeLabelAttribute(): string
    {
        return $this->packaging_type === 'inner_box' ? 'Inner Box' : 'Direct';
    }

    public function getPackagingSummaryAttribute(): string
    {
        if (
            $this->packaging_type === 'inner_box'
            && (int) $this->units_per_inner_box > 0
            && (int) $this->inner_box_quantity > 0
        ) {
            $units = (int) $this->units_per_inner_box;
            $innerQty = (int) $this->inner_box_quantity;
            $capacity = $units * $innerQty;
            $total = (float) $this->total_units;

            if ($total > 0 && $total < $capacity - 0.0001) {
                return number_format($units, 0, ',', '.') . ' pcs/inner × ' .
                    number_format($innerQty, 0, ',', '.') . ' inner = ' .
                    fmt_qty($total) . '/' . number_format($capacity, 0, ',', '.') . ' pcs (partial)';
            }

            return number_format($units, 0, ',', '.') . ' pcs/inner × ' .
                number_format($innerQty, 0, ',', '.') . ' inner = ' .
                fmt_qty($this->total_units) . ' pcs';
        }

        return 'Direct — ' . fmt_qty($this->total_units) . ' pcs';
    }

    /**
     * Normalisasi data packaging dari form/API.
     *
     * Inner box boleh parsial pada inner terakhir: total qty harus berada
     * di antara (jumlah inner - 1) x units dan kapasitas penuh.
     *
     * @throws \InvalidArgumentException
     */
    public static function packagingAttributes(string $type, $unitsPerInnerBox, $innerBoxQuantity, $totalUnits): array
    {
        if ($type === 'inner_box') {
            $units = filter_var($unitsPerInnerBox, FILTER_VALIDATE_INT);
            $innerQty = filter_var($innerBoxQuantity, FILTER_VALIDATE_INT);

            if ($units === false || $units < 1) {
                throw new \InvalidArgumentException('Units per inner box harus bilangan bulat lebih dari 0.');
            }
            if ($innerQty === false || $innerQty < 1) {
                throw new \InvalidArgumentException('Inner box quantity harus bilangan bulat lebih dari 0.');
            }

            $capacity = $units * $innerQty;
            if ($totalUnits === null || $totalUnits === '') {
                $total = $capacity;
            } else {
                $total = (float) $totalUnits;
                if ($total <= 0) {
                    throw new \InvalidArgumentException('Total units harus lebih dari 0.');
                }
            }

            $total = round($total, 2);
            $minimumFullInner = ($innerQty - 1) * $units;

            if ($total > $capacity + 0.005) {
                throw new \InvalidArgumentException(
                    'Total units melebihi kapasitas inner box (' . $capacity . ' pcs).'
                );
            }

            if ($total <= $minimumFullInner + 0.0001) {
                throw new \InvalidArgumentException(
                    'Total units tidak sesuai konfigurasi inner box. Gunakan jumlah inner box yang lebih kecil untuk qty ini.'
                );
            }

            return [
                'packaging_type' => 'inner_box',
                'units_per_inner_box' => $units,
                'inner_box_quantity' => $innerQty,
                'total_units' => $total,
            ];
        }

        if ($type !== 'direct') {
            throw new \InvalidArgumentException('Packaging type tidak valid.');
        }

        if ($totalUnits === null || $totalUnits === '' || (float) $totalUnits <= 0) {
            throw new \InvalidArgumentException('Total units harus lebih dari 0.');
        }

        return [
            'packaging_type' => 'direct',
            'units_per_inner_box' => null,
            'inner_box_quantity' => null,
            'total_units' => (float) $totalUnits,
        ];
    }

    /**
     * Warisi konfigurasi packaging untuk qty turunan (retur sebagian/repack).
     * Inner box hanya dipertahankan bila qty masih kelipatan unit per inner box.
     */
    public static function inheritedPackagingAttributes(SekunderBox $source, float $qty): array
    {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Qty turunan harus lebih dari 0.');
        }

        $unitsPerInner = (int) $source->units_per_inner_box;
        if (
            $source->packaging_type === 'inner_box'
            && $unitsPerInner > 0
            && abs(fmod($qty, $unitsPerInner)) < 0.0001
        ) {
            return self::packagingAttributes('inner_box', $unitsPerInner, (int) ($qty / $unitsPerInner), $qty);
        }

        return self::packagingAttributes('direct', null, null, $qty);
    }
}
