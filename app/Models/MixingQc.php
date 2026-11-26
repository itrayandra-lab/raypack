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
        'po_item_id',
        'qc_round',
        'qc_no',
        'batch_no',
        'product_name',
        'quantity_sample',
        'uom',
        'kondisi',
        'aging',
        'treatment',
        'dosage_form',
        'dosage_form',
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
        return $this->hasMany(MixingQcItem::class, 'quality_check_id');
    }

    public function viscoSamples()
    {
        return $this->hasMany(MixingQcVisco::class, 'mixing_qc_id');
    }

    /** Kesimpulan pemeriksaan stok disimpan di kolom note (Keterangan); data lama ada di catatan. */
    public function getKesimpulanAttribute(): ?string
    {
        return $this->note ?: $this->catatan;
    }

    /** Tes tetap untuk pemeriksaan produk jadi. */
    public const FINISHED_GOOD_TESTS = [
        'Bentuk', 'Warna', 'Bau', 'pH',
        'Kesesuaian No Batch', 'Kesesuaian POM NA', 'Kesesuaian Berat Netto', 'Kesesuaian Stiker',
    ];

    /** Tes kemasan dikelompokkan per bagian (baris judul kuning di lembar). */
    private const PACKAGING_PARTS = ['Warna', 'Dimensi (cm)', 'Berat (gr)', 'Jenis Bahan'];
    public const PACKAGING_SECTIONS = [
        'WADAH' => ['Bentuk', 'Warna', 'Dimensi (cm)', 'Berat (gr)', 'Netto', 'Jenis Bahan', 'Tes Kebocoran', 'Kesesuaian Tutup'],
        'TUTUP' => self::PACKAGING_PARTS,
        'INNER' => self::PACKAGING_PARTS,
        'RUBBER' => self::PACKAGING_PARTS,
        'PUMP' => self::PACKAGING_PARTS,
        'RING' => self::PACKAGING_PARTS,
        'PIPET/SELANG' => self::PACKAGING_PARTS,
        'APLIKATOR' => self::PACKAGING_PARTS,
        'KEBERSIHAN KEMASAN' => ['Kebersihan luar kemasan', 'Kebersihan dalam kemasan', 'Kekuatan printing *khusus kemasan yang di printing', 'Bau'],
    ];

    /** Kunci penyimpanan satu poin kemasan (nama poin berulang antar bagian). */
    private static function packagingKey(string $section, string $tes): string
    {
        return $section . ' - ' . $tes;
    }

    /** Daftar kunci poin sesuai jenis lembar (urutan = urutan baris). */
    public function tests(): array
    {
        if ($this->type === self::TYPE_PACKAGING) {
            $keys = [];
            foreach (self::PACKAGING_SECTIONS as $section => $list) {
                foreach ($list as $tes) {
                    $keys[] = self::packagingKey($section, $tes);
                }
            }

            return $keys;
        }

        return $this->type === self::TYPE_FINISHED_GOOD ? self::FINISHED_GOOD_TESTS : self::STOCK_TESTS;
    }

    /** Baris tes sesuai urutan tests() (standar = spesifikasi); kemasan membawa section + nomor per bagian. */
    public function stockRows(array $defaults = []): array
    {
        $saved = $this->exists ? $this->items->keyBy('check_point') : collect();
        $rows = [];

        if ($this->type === self::TYPE_PACKAGING) {
            foreach (self::PACKAGING_SECTIONS as $section => $list) {
                foreach ($list as $n => $tes) {
                    $key = self::packagingKey($section, $tes);
                    $rows[] = [
                        'section' => $section,
                        'no' => $n + 1,
                        'tes' => $tes,
                        'spesifikasi' => ($saved[$key]->standard ?? '') !== '' ? $saved[$key]->standard : ($defaults[$key] ?? ''),
                        'hasil' => $saved[$key]->result ?? '',
                        'status' => $saved[$key]->status ?? '',
                    ];
                }
            }

            return $rows;
        }

        foreach ($this->tests() as $i => $t) {
            $rows[] = [
                'section' => null,
                'no' => $i + 1,
                'tes' => $t,
                'spesifikasi' => ($saved[$t]->standard ?? '') !== '' ? $saved[$t]->standard : ($defaults[$t] ?? ''),
                'hasil' => $saved[$t]->result ?? '',
                'status' => $saved[$t]->status ?? '',
            ];
        }

        return $rows;
    }

    /**
     * Huruf nomor QC per jenis pemeriksaan (tiap huruf punya urutan sendiri):
     * A bahan baku, R ruahan, J produk jadi, kemasan: P primer, S setiker, T unit box.
     */
    public static function qcLetterForStock(Stock $stock): string
    {
        if ($stock->item_type === 'FinishGoodItem') {
            return 'J';
        }
        if ($stock->item_type === 'PackagingType') {
            // Default Primer (P); petugas bisa mengganti ke S / T di halaman Proses QC.
            return 'P';
        }

        return 'A';
    }

    /** Nomor QC: MMYY-<huruf>ddd-nnn (ddd = urutan hari dalam bulan, nnn = urutan dalam bulan, per huruf). */
    public static function nextStockQcNo(string $letter = 'A'): string
    {
        $letter = strtoupper($letter);
        $now = now();
        $mmyy = $now->format('my');
        $rows = static::withoutGlobalScopes()->where('qc_no', 'like', $mmyy . '-' . $letter . '%')->get(['qc_no', 'created_at']);

        $maxSeq = 0;
        $maxDay = 0;
        $todayDay = null;
        foreach ($rows as $r) {
            if (! preg_match('/^' . $mmyy . '-' . $letter . '(\d+)-(\d+)$/', $r->qc_no, $m)) {
                continue;
            }
            $maxDay = max($maxDay, (int) $m[1]);
            $maxSeq = max($maxSeq, (int) $m[2]);
            if ($r->created_at && $r->created_at->isSameDay($now)) {
                $todayDay = max($todayDay ?? 0, (int) $m[1]);
            }
        }

        return sprintf('%s-%s%03d-%03d', $mmyy, $letter, $todayDay ?? ($maxDay + 1), $maxSeq + 1);
    }
}
