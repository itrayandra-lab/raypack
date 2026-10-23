<?php

namespace App\Services;

use App\Models\SekunderBox;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class SekunderBoxReturnService
{
    public function __construct(
        private SekunderBoxStockService $stockService,
    ) {}

    /**
     * Retur satu dus dari Gudang Produk Jadi ke sekunder.
     *
     * Retur penuh memakai dus/QR yang sama. Retur sebagian memecah dus:
     * dus lama tetap di gudang dengan sisa qty (dan wajib print ulang),
     * bagian yang diretur menjadi dus baru berstatus Return.
     */
    public function returnBox(
        SekunderBox $box,
        float $qty,
        ?int $preferredStockId,
        ?string $reason,
        int $userId
    ): array {
        return DB::transaction(function () use ($box, $qty, $preferredStockId, $reason, $userId) {
            $lockedBox = SekunderBox::lockForUpdate()->findOrFail($box->id);
            $this->validateReturn($lockedBox, $qty);

            // Samakan qty dengan sisa dus jika selisihnya hanya pembulatan,
            // supaya retur penuh tidak meninggalkan sisa 0,001 pcs.
            $qtySisa = (float) $lockedBox->qty_sisa;
            if (abs($qty - $qtySisa) < 0.005) {
                $qty = $qtySisa;
            }

            $stock = $this->stockService->findStockForBox($lockedBox, $preferredStockId, $qty);
            if (!$stock) {
                throw new \Exception(
                    'Stok GPJ untuk dus ' . ($lockedBox->box_code ?? $lockedBox->box_number) .
                    ' tidak ditemukan. Pastikan batch produk sudah tercatat di Gudang Produk Jadi.'
                );
            }

            $lockedStock = Stock::lockForUpdate()->findOrFail($stock->id);

            if ($lockedBox->stock_id && (int) $lockedBox->stock_id !== (int) $lockedStock->id) {
                throw new \Exception(
                    'Dus ' . ($lockedBox->box_code ?? $lockedBox->box_number) .
                    ' tercatat pada stok GPJ lain. Muat ulang halaman retur dari stok yang benar.'
                );
            }

            if ($lockedStock->status_qc !== 'Release') {
                throw new \Exception("Stok batch {$lockedStock->batch_number} belum Release (status: {$lockedStock->status_qc}).");
            }

            if ($qty > (float) $lockedStock->qty_available + 0.0001) {
                throw new \Exception(
                    'Stok tersedia tidak cukup. Qty retur ' . $this->fmt($qty) .
                    ' pcs, tersedia ' . $this->fmt($lockedStock->qty_available) . ' pcs.'
                );
            }

            if ($qty > (float) $lockedStock->qty_total + 0.0001) {
                throw new \Exception('Qty retur melebihi qty total stok.');
            }

            $sourceStatus = $lockedBox->warehouse_status;
            $sourceIdDus = $lockedBox->box_code ?: ('DUS-' . $lockedBox->id);
            $isFull = abs($qty - (float) $lockedBox->qty_sisa) < 0.005;
            $newBox = null;

            if ($isFull) {
                $lockedBox->warehouse_status = 'dikembalikan';
                $lockedBox->stock_id = null;
                $lockedBox->returned_at = now();
                $lockedBox->return_reason = $reason;
                $lockedBox->returned_by = $userId;
                $lockedBox->returned_from_status = $sourceStatus;
                // Qty label tidak berubah pada retur penuh. Jangan reset flag
                // print ulang: bisa jadi dus ini sebelumnya sudah retur sebagian
                // dan label lamanya sudah tidak sesuai qty.
                $lockedBox->remarks = $this->appendNote(
                    $lockedBox->remarks,
                    '[Retur] ' . ($reason ?: 'Retur ke sekunder')
                );
                $lockedBox->updated_by = $userId;
                $lockedBox->save();
                $returnedBox = $lockedBox;
            } else {
                $returnedBox = $this->createReturnedBox($lockedBox, $qty, $reason, $userId, $sourceStatus);

                $lockedBox->total_units = (float) $lockedBox->total_units - $qty;
                $this->normalizePartialSourcePackaging($lockedBox);
                // Retur sebagian dari status dikirim berarti dus ini sudah ada
                // di gudang (stoknya sudah dibuat), jadi normalisasi ke diterima
                // agar tidak bisa diterima dua kali.
                if ($lockedBox->warehouse_status === 'dikirim') {
                    $lockedBox->warehouse_status = 'diterima';
                }
                if (!$lockedBox->stock_id) {
                    $lockedBox->stock_id = $lockedStock->id;
                }
                // Qty dus lama berubah -> label lama tidak boleh dipakai lagi.
                $lockedBox->needs_reprint = true;
                $lockedBox->remarks = $this->appendNote(
                    $lockedBox->remarks,
                    '[Retur sebagian] ' . $this->fmt($qty) . ' pcs -> ' . $returnedBox->box_code .
                    ($reason ? ' | ' . $reason : '')
                );
                $lockedBox->updated_by = $userId;
                $lockedBox->save();
                $newBox = $returnedBox;
            }

            $lockedStock->qty_total = (float) $lockedStock->qty_total - $qty;
            $lockedStock->qty_available = (float) $lockedStock->qty_available - $qty;
            $lockedStock->last_updated = now();
            $lockedStock->save();

            $productId = optional(optional($lockedBox->productionItem)->production)->product_id
                ?: $lockedStock->item_id;

            $referenceNo = 'RETUR-SEKUNDER-' . $sourceIdDus . ($newBox ? '-' . $newBox->id : '');
            $notes = $isFull
                ? 'Retur ke Sekunder | Box: ' . $sourceIdDus . ' | ' . $lockedStock->batch_number .
                    ($reason ? ' | ' . $reason : '')
                : 'Retur sebagian: ' . $sourceIdDus . ' -> ' . $newBox->box_code .
                    ' | ' . $lockedStock->batch_number . ($reason ? ' | ' . $reason : '');

            StockMovement::create([
                'stock_id'         => $lockedStock->id,
                'transaction_date' => now()->toDateString(),
                'batch_number'     => $lockedStock->batch_number,
                'movement_type'    => 'Keluar',
                'qty_change'       => -$qty,
                'original_uom_id'  => $lockedStock->uom_id,
                'converted_uom_id' => $lockedStock->uom_id,
                'original_qty'     => $qty,
                'converted_qty'    => $qty,
                'reference_no'     => $referenceNo,
                'product_id'       => $productId,
                'notes'            => $notes,
                'created_by'       => $userId,
            ]);

            if ($lockedBox->sekunderJob) {
                $lockedBox->sekunderJob->activities()->create([
                    'activity'   => 'RETURN',
                    'note'       => $notes,
                    'created_by' => $userId,
                    'started_at' => now(),
                ]);
            }

            return [
                'box'      => $lockedBox,
                'new_box'  => $newBox,
                'stock'    => $lockedStock,
                'qty'      => $qty,
                'full'     => $isFull,
            ];
        });
    }

    private function validateReturn(SekunderBox $box, float $qty): void
    {
        if (!in_array($box->warehouse_status, ['dikirim', 'diterima'], true)) {
            $message = $box->warehouse_status === 'dikembalikan'
                ? 'Dus ini sudah diretur ke sekunder.'
                : ($box->warehouse_status === 'dikeluarkan'
                    ? 'Dus ini sudah dikeluarkan dari gudang dan tidak bisa diretur.'
                    : 'Dus ini belum dikirim ke Gudang Produk Jadi.');

            throw new \Exception($message);
        }

        if ((float) $box->outgoing_quantity > 0) {
            throw new \Exception(
                'Dus ' . ($box->box_code ?? $box->box_number) .
                ' tidak bisa diretur karena sudah ada qty keluar (' . $this->fmt($box->outgoing_quantity) . ' pcs).'
            );
        }

        // Dus yang masih menunggu penerimaan belum masuk stok GPJ. Kalau
        // batch-nya sudah punya stok dari dus lain, retur di sini akan
        // mengurangi stok yang bukan milik dus ini.
        if ($box->warehouse_status === 'dikirim' && !$box->stock_id) {
            throw new \Exception(
                'Dus ' . ($box->box_code ?? $box->box_number) .
                ' masih menunggu penerimaan Gudang Produk Jadi. Terima dus terlebih dahulu sebelum retur.'
            );
        }

        if ($qty <= 0) {
            throw new \Exception('Qty retur harus lebih dari 0.');
        }

        if ($qty > (float) $box->qty_sisa + 0.005) {
            throw new \Exception(
                'Qty retur melebihi sisa dus (' . $this->fmt($box->qty_sisa) . ' pcs).'
            );
        }
    }

    private function createReturnedBox(
        SekunderBox $source,
        float $qty,
        ?string $reason,
        int $userId,
        string $sourceStatus
    ): SekunderBox {
        $prefix = preg_replace('/[^A-Za-z0-9]/', '', $source->batch_number ?? '');
        $date = date('dmy');
        $nextNo = ((int) SekunderBox::where('secondary_job_id', $source->secondary_job_id)->max('box_number')) + 1;
        $packaging = SekunderBox::inheritedPackagingAttributes($source, $qty);
        $packaging['total_units'] = round((float) $packaging['total_units'], 2);

        do {
            $suffix = '-' . $date . '-' . str_pad($nextNo, 3, '0', STR_PAD_LEFT);
            $idDus = substr($prefix, 0, max(0, 20 - strlen($suffix))) . $suffix;
            $exists = SekunderBox::where('box_code', $idDus)->exists();
            if ($exists) {
                $nextNo++;
            }
        } while ($exists);

        return SekunderBox::create(array_merge([
            'secondary_job_id'      => $source->secondary_job_id,
            'production_item_id'   => $source->production_item_id,
            'stock_id'             => null,
            'box_code'             => $idDus,
            'batch_number'         => $source->batch_number,
            'product_name'         => $source->product_name,
            'outgoing_quantity'    => 0,
            'box_number'           => $nextNo,
            'remarks'              => 'Retur sebagian dari ' . ($source->box_code ?? $source->box_number) .
                ($reason ? ' | ' . $reason : ''),
            'qc_status'            => $source->qc_status,
            'warehouse_status'     => 'dikembalikan',
            'returned_at'          => now(),
            'return_reason'        => $reason,
            'returned_by'          => $userId,
            'returned_from_status' => $sourceStatus,
            'needs_reprint'        => true,
            'created_by'           => $userId,
            'updated_by'           => $userId,
        ], $packaging));
    }

    private function normalizePartialSourcePackaging(SekunderBox $box): void
    {
        if ($box->packaging_type !== 'inner_box') {
            return;
        }

        $unitsPerInner = (int) $box->units_per_inner_box;
        $remaining = (float) $box->total_units;

        if (
            $unitsPerInner > 0
            && $remaining > 0
            && abs(fmod($remaining, $unitsPerInner)) < 0.0001
        ) {
            $box->inner_box_quantity = (int) ($remaining / $unitsPerInner);
            return;
        }

        // Sisa qty tidak lagi membentuk konfigurasi inner box yang utuh.
        $box->packaging_type = 'direct';
        $box->units_per_inner_box = null;
        $box->inner_box_quantity = null;
    }

    private function appendNote(?string $old, string $new): string
    {
        return trim(($old ? $old . "\n" : '') . $new);
    }

    private function fmt($value): string
    {
        $value = (float) $value;

        return $value == (int) $value
            ? number_format($value, 0, ',', '.')
            : rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}
