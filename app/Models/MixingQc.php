<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MixingQc extends Model
{
    protected $table = 't_quality_check';

    /** Jenis lembar pemeriksaan (kolom type). */
    public const TYPE_BULK = 'BULK';                  // ruahan
    public const TYPE_MIXING = 'MIXING';
    public const TYPE_RAW_MATERIAL = 'RAW_MATERIAL';
    public const TYPE_PACKAGING = 'PACKAGING';
    public const TYPE_FINISHED_GOOD = 'FINISHED_GOOD';

    /** Sumber batch (context_type): context_id menunjuk ke tabel ini. */
    public const CONTEXT_STOCK = 'Stock';             // t_stock.id
    public const CONTEXT_PRODUCTION_ITEM = 'ProductionItem'; // t_production_items.id
    public const CONTEXT_MIXING = 'Mixing';           // t_mixing.id

    /** Tes tetap untuk pemeriksaan bahan baku/kemasan. */
    public const STOCK_TESTS = ['Bau', 'Warna', 'Bentuk', 'Viskositas', 'Kelarutan', 'Nilai pH', 'Berat Jenis'];

    /** type + context untuk QC ruahan: context_id = t_production_items.id dari batch_no. */
    public static function bulkContext(string $batchNo): array
    {
        return [
            'type' => self::TYPE_BULK,
            'context_type' => self::CONTEXT_PRODUCTION_ITEM,
            'context_id' => \Illuminate\Support\Facades\DB::table('t_production_items')->where('batch_no', $batchNo)->min('id'),
        ];
    }

    public static function mixingContext(int $mixingId): array
    {
        return ['type' => self::TYPE_MIXING, 'context_type' => self::CONTEXT_MIXING, 'context_id' => $mixingId];
    }

    protected $fillable = [
        'type',
        'context_type',
        'context_id',
        'qc_round',
        'qc_no',
        'batch_no',
        'product_name',
        'quantity_sample',
        'uom',
        'kondisi',
        'aging',
        'treatment',
        'note',
        'catatan',
        'tanggal',
        'status',
        'checked_by',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'tanggal'    => 'date:Y-m-d',
        'qc_round'   => 'integer',
    ];

    public function mixing()
    {
        return $this->belongsTo(Mixing::class, 'context_id');
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function items()
    {
        return $this->hasMany(MixingQcItem::class, 'mixing_qc_id');
    }

    public function viscoSamples()
    {
        return $this->hasMany(MixingQcVisco::class, 'mixing_qc_id');
    }

    /** Kesimpulan pemeriksaan stok disimpan di kolom catatan. */
    public function getKesimpulanAttribute(): ?string
    {
        return $this->catatan;
    }

    /** 7 baris tes sesuai urutan STOCK_TESTS (standar = spesifikasi). */
    public function stockRows(): array
    {
        $saved = $this->exists ? $this->items->keyBy('point_pengecekan') : collect();

        return array_map(fn ($t) => [
            'tes' => $t,
            'spesifikasi' => $saved[$t]->standar ?? '',
            'hasil' => $saved[$t]->hasil ?? '',
        ], self::STOCK_TESTS);
    }

    /** Nomor QC bahan baku: MMYY-Addd-nnn (ddd = urutan hari dalam bulan, nnn = urutan dalam bulan). */
    public static function nextStockQcNo(): string
    {
        $now = now();
        $mmyy = $now->format('my');
        $rows = static::withoutGlobalScopes()->where('qc_no', 'like', $mmyy . '-A%')->get(['qc_no', 'created_at']);

        $maxSeq = 0;
        $maxDay = 0;
        $todayDay = null;
        foreach ($rows as $r) {
            if (! preg_match('/^' . $mmyy . '-A(\d+)-(\d+)$/', $r->qc_no, $m)) {
                continue;
            }
            $maxDay = max($maxDay, (int) $m[1]);
            $maxSeq = max($maxSeq, (int) $m[2]);
            if ($r->created_at && $r->created_at->isSameDay($now)) {
                $todayDay = max($todayDay ?? 0, (int) $m[1]);
            }
        }

        return sprintf('%s-A%03d-%03d', $mmyy, $todayDay ?? ($maxDay + 1), $maxSeq + 1);
    }
}
