<?php

namespace App\Services;

use App\Models\SekunderBox;
use App\Models\SekunderJob;
use Illuminate\Support\Facades\DB;

class SekunderBoxMergeService
{
    public function __construct(
        private SekunderBoxStockService $stockService,
    ) {}

    /**
     * Gabungkan beberapa dus menjadi satu dus target (nomor dus terkecil).
     *
     * Aturan:
     * - semua dus harus dari batch/produksi dan status QC yang sama;
     * - qty keluar harus 0;
     * - total qty tidak boleh melebihi qty_per_dus;
     * - Draft/Return boleh dicampur selama belum punya stok GPJ;
     * - Dikirim hanya sesama Dikirim dan belum tertaut stok;
     * - Diterima hanya sesama Diterima dan harus berada di stok GPJ yang sama.
     */
    public function merge(array $boxIds, int $userId): array
    {
        $boxIds = array_values(array_unique(array_map('intval', $boxIds)));

        if (count($boxIds) < 2) {
            throw new \Exception('Pilih minimal 2 dus untuk digabung.');
        }

        return DB::transaction(function () use ($boxIds, $userId) {
            $initial = SekunderBox::whereIn('id', $boxIds)->get();
            if ($initial->count() !== count($boxIds)) {
                throw new \Exception('Sebagian dus tidak ditemukan. Muat ulang halaman lalu coba lagi.');
            }

            $initialTarget = $initial->sortBy('box_number')->first();
            $job = SekunderJob::lockForUpdate()->find($initialTarget->secondary_job_id);
            if (!$job) {
                throw new \Exception('Batch sekunder untuk dus ini tidak ditemukan.');
            }

            $boxes = SekunderBox::whereIn('id', $boxIds)->lockForUpdate()->get();
            if ($boxes->count() !== count($boxIds)) {
                throw new \Exception('Sebagian dus berubah atau sudah dihapus. Muat ulang halaman lalu coba lagi.');
            }

            $target = $boxes->sortBy('box_number')->first();
            $sourceBoxes = $boxes->where('id', '!=', $target->id)->values();
            $totalQty = (float) $boxes->sum('total_units');
            $maxQty = (float) ($job->qty_per_dus ?: 100);
            if ($maxQty <= 0) {
                $maxQty = 100;
            }

            $packagingType = $target->packaging_type ?: 'direct';
            $unitsPerInner = (int) $target->units_per_inner_box;

            foreach ($boxes as $box) {
                if ((int) $box->secondary_job_id !== (int) $target->secondary_job_id ||
                    (int) $box->production_item_id !== (int) $target->production_item_id) {
                    throw new \Exception('Semua dus harus berasal dari batch produksi yang sama.');
                }

                if ((string) $box->batch_number !== (string) $target->batch_number) {
                    throw new \Exception('Semua dus harus memiliki nomor batch yang sama.');
                }

                if ($box->qc_status !== $target->qc_status) {
                    throw new \Exception('Dus dengan status QC berbeda tidak bisa digabung.');
                }

                if ((string) ($box->packaging_type ?: 'direct') !== (string) $packagingType) {
                    throw new \Exception('Dus dengan tipe packaging berbeda tidak bisa digabung.');
                }

                if ($packagingType === 'inner_box' && (int) $box->units_per_inner_box !== $unitsPerInner) {
                    throw new \Exception('Dus inner box dengan units per inner box berbeda tidak bisa digabung.');
                }

                if ((float) $box->outgoing_quantity > 0) {
                    throw new \Exception(
                        'Dus ' . ($box->box_code ?? $box->box_number) .
                        ' sudah memiliki qty keluar dan tidak bisa digabung.'
                    );
                }

                if ((float) $box->total_units >= $maxQty - 0.005) {
                    throw new \Exception(
                        'Dus ' . ($box->box_code ?? $box->box_number) .
                        ' sudah mencapai qty maksimum per dus (' . $this->fmt($maxQty) . ' pcs).'
                    );
                }
            }

            if ($totalQty > $maxQty + 0.005) {
                throw new \Exception(
                    'Total qty hasil gabungan (' . $this->fmt($totalQty) .
                    ' pcs) melebihi qty maksimum per dus (' . $this->fmt($maxQty) . ' pcs).'
                );
            }

            $stockId = $this->validateWarehouseStatus($boxes, $target);

            $sourceList = $sourceBoxes->map(function ($box) {
                return ($box->box_code ?? $box->box_number) . ' (' . $this->fmt($box->total_units) . ' pcs)';
            })->implode(', ');

            $note = '[Merge] ' . count($sourceBoxes) . ' dus -> ' .
                ($target->box_code ?? $target->box_number) . ': ' . $sourceList .
                ' | Total ' . $this->fmt($totalQty) . ' pcs';

            if ($packagingType === 'inner_box') {
                if ($unitsPerInner <= 0 || abs(fmod($totalQty, $unitsPerInner)) > 0.0001) {
                    throw new \Exception('Total qty hasil merge tidak membentuk konfigurasi inner box yang utuh.');
                }
                $target->inner_box_quantity = (int) ($totalQty / $unitsPerInner);
            } else {
                $target->packaging_type = 'direct';
                $target->units_per_inner_box = null;
                $target->inner_box_quantity = null;
            }

            $target->total_units = $totalQty;
            $target->needs_reprint = true;
            if ($stockId && !$target->stock_id) {
                $target->stock_id = $stockId;
            }
            $target->remarks = trim(($target->remarks ? $target->remarks . "\n" : '') . $note);
            $target->updated_by = $userId;
            $target->save();

            SekunderBox::whereIn('id', $sourceBoxes->pluck('id'))->delete();

            $job->activities()->create([
                'activity'   => 'MERGE',
                'note'       => $note,
                'created_by' => $userId,
                'started_at' => now(),
            ]);

            return [
                'box'        => $target,
                'sources'    => $sourceBoxes,
                'total_qty'  => $totalQty,
                'max_qty'    => $maxQty,
            ];
        });
    }

    private function validateWarehouseStatus($boxes, SekunderBox $target): ?int
    {
        $statuses = $boxes->pluck('warehouse_status')->unique()->values();
        $isSekunder = $statuses->every(fn ($status) => in_array($status, ['draft', 'dikembalikan'], true));

        if ($isSekunder) {
            if ($boxes->contains(fn ($box) => (bool) $box->stock_id)) {
                throw new \Exception('Dus Draft/Return yang sudah tertaut stok GPJ tidak bisa digabung.');
            }

            return null;
        }

        if ($statuses->count() !== 1) {
            throw new \Exception(
                'Dus dengan status berbeda tidak bisa digabung. ' .
                'Draft dan Return boleh dicampur; status lain harus sama.'
            );
        }

        $status = $statuses->first();

        if ($status === 'dikirim') {
            if ($boxes->contains(fn ($box) => (bool) $box->stock_id)) {
                throw new \Exception('Dus Dikirim yang sudah tertaut stok GPJ tidak bisa digabung.');
            }

            return null;
        }

        if ($status === 'diterima') {
            $stockIds = $boxes->map(function ($box) {
                if ($box->stock_id) {
                    return (int) $box->stock_id;
                }

                return (int) optional($this->stockService->findStockForBox($box))->id ?: null;
            });

            if ($stockIds->contains(null)) {
                throw new \Exception('Stok GPJ untuk salah satu dus tidak ditemukan.');
            }

            if ($stockIds->unique()->count() > 1) {
                throw new \Exception('Dus Diterima harus berasal dari stok GPJ yang sama untuk bisa digabung.');
            }

            return (int) $stockIds->first();
        }

        throw new \Exception(
            'Dus dengan status ' . $target->warehouse_status_label . ' tidak bisa digabung.'
        );
    }

    private function fmt($value): string
    {
        $value = (float) $value;

        return $value == (int) $value
            ? number_format($value, 0, ',', '.')
            : rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}
