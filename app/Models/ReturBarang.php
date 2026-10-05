<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturBarang extends Model
{
    protected $table = 't_retur_barang';

    protected $fillable = [
        'nomor_retur', 'procurement_order_id', 'supplier_id',
        'tanggal_retur', 'no_invoice_retur', 'alasan', 'catatan', 'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal_retur' => 'date',
    ];

    public function procurementOrder()
    {
        return $this->belongsTo(ProcurementOrder::class, 'procurement_order_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function items()
    {
        return $this->hasMany(ReturBarangItem::class, 'retur_barang_id');
    }

    /** Keputusan supplier atas barang yang diretur. */
    public function resolutions()
    {
        return $this->hasMany(ReturnResolution::class, 'retur_barang_id');
    }

    /** PO-PO pengganti yang dibuat dari return ini. */
    public function replacementPos()
    {
        return ProcurementOrder::where('source_return_id', $this->id)->get();
    }

    public static function generateNomorRetur(): string
    {
        $month = date('n');
        $year  = date('Y');
        $last  = static::whereYear('created_at', $year)->whereMonth('created_at', $month)
            ->orderByDesc('id')->first();
        $seq = $last ? ((int) explode('/', $last->nomor_retur)[0] + 1) : 1;
        return str_pad($seq, 3, '0', STR_PAD_LEFT) . '/RTR/' . $month . '/' . $year;
    }
}
