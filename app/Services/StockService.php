<?php

namespace App\Services;

use App\Helpers\BatchCodeGenerator;
use App\Helpers\UnitConverter;
use App\Models\IngredientsTechnical;
use App\Models\Stock;
use App\Models\StockCoa;
use App\Models\StockMovement;
use App\Models\StockReserve;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function __construct(
        private BatchCodeGenerator $batchCodeGenerator,
        private UnitConverter $unitConverter,
        private StockAutoCreateService $stockAutoCreate,
    ) {}

    /**
     * Receive new stock, generate batch codes for all kemasan at once, convert units,
     * create Stock + StockMovement 'Masuk' + StockCoa per kemasan — all in one DB transaction.
     *
     * Expected $data keys:
     *   prefix, company_id (default 3 = PT LUNARAY CAHYA ABADI),
     *   item_type, item_id, supplier_id, warehouse_id, warehouses_category,
     *   item_category, uom_id, uom_name (string, e.g. 'kg'), date_in, expiry_date,
     *   qty_list (array of floats, each = qty per package in user-facing unit),
     *   po_reference (optional), note (optional),
     *   coa_file_path (optional), converted_uom_id (optional)
     *
     * @return Stock[] array of created Stock records
     */
    public function receiveStock(array $data, int $userId): array
    {
        return DB::transaction(function () use ($data, $userId) {
            $prefix = $data['prefix'];
            $dateIn = Carbon::parse($data['date_in']);
            $uomName = $data['uom_name'] ?? 'gr';
            $qtyList = $data['qty_list'] ?? [];

            // Backward compatibility: single qty_input + jumlah_kemasan
            if (empty($qtyList) && isset($data['qty_input'])) {
                $qtyInput = (float) ($data['qty_input'] ?? 0);
                $jumlahKemasan = (int) ($data['jumlah_kemasan'] ?? 1);
                $qtyList = array_fill(0, $jumlahKemasan, $qtyInput);
            }

            $jumlahKemasan = count($qtyList);

            // Jika tidak ada converted_uom_id (satuan sudah terkecil), gunakan uom_id yang sama
            $convertedUomId = $data['converted_uom_id'] ?? $data['uom_id'];

            // Use custom batch numbers if provided, otherwise auto-generate
            if (! empty($data['batch_numbers']) && count($data['batch_numbers']) === $jumlahKemasan) {
                $batchCodes = $data['batch_numbers'];
            } else {
                // Generate ALL batch codes at once — same seq number, different letters (001A, 001B, 001C)
                $batchCodes = $this->batchCodeGenerator->generate($prefix, $jumlahKemasan, $dateIn);
            }

            $stocks = [];
            $statusQc = $data['status_qc'] ?? 'Check QC';
            foreach ($batchCodes as $idx => $batchNumber) {
                $qtyInput = (float) ($qtyList[$idx] ?? 0);

                // Convert to lowest unit (kg → gram, L → ml)
                $qtyTotal = $this->unitConverter->toLowest($qtyInput, $uomName);

                $stock = Stock::create([
                    'batch_number' => $batchNumber,
                    'company_id' => $data['company_id'] ?? 3,
                    'item_type' => $data['item_type'] ?? null,
                    'item_id' => $data['item_id'] ?? null,
                    'supplier_id' => $data['supplier_id'] ?? null,
                    'warehouse_id' => $data['warehouse_id'] ?? null,
                    'warehouses_category' => $data['warehouses_category'] ?? null,
                    'item_category' => $data['item_category'] ?? null,
                    'uom_id' => $data['uom_id'] ?? null,
                    'original_uom_id' => $data['uom_id'] ?? null,
                    'converted_uom_id' => $convertedUomId,
                    'original_qty' => $qtyInput,
                    'converted_qty' => $qtyTotal,
                    'date_in' => $dateIn->toDateString(),
                    'expiry_date' => isset($data['expiry_date']) && $data['expiry_date']
                                                ? Carbon::parse($data['expiry_date'])->toDateString()
                                                : null,
                    'qty_total' => $qtyTotal,
                    'qty_available' => $statusQc === 'Release' ? $qtyTotal : 0,
                    'qty_reserved' => 0,
                    'status_qc' => $statusQc,
                    'po_reference' => $data['po_reference'] ?? null,
                    'note' => $data['note'] ?? null,
                    'last_updated' => now(),
                    'created_by' => $userId,
                ]);

                StockMovement::create([
                    'stock_id' => $stock->id,
                    'transaction_date' => $dateIn->toDateString(),
                    'batch_number' => $batchNumber,
                    'movement_type' => 'Masuk',
                    'qty_change' => $qtyTotal,
                    'original_uom_id' => $data['uom_id'] ?? null,
                    'converted_uom_id' => $convertedUomId,
                    'original_qty' => $qtyInput,
                    'converted_qty' => $qtyTotal,
                    'reference_no' => $data['po_reference'] ?? null,
                    'notes' => $data['note'] ?? null,
                    'created_by' => $userId,
                ]);

                // Create COA record (hanya file dan expired date)
                if (! empty($data['coa_file_path']) || ! empty($data['expiry_date'])) {
                    $coaData = [
                        'stock_id' => $stock->id,
                        'expired_date' => isset($data['expiry_date']) && $data['expiry_date']
                                            ? Carbon::parse($data['expiry_date'])->toDateString()
                                            : null,
                        'file_path' => $data['coa_file_path'] ?? null,
                        'created_by' => $userId,
                    ];

                    $coa = StockCoa::create($coaData);

                    // Update stock with coa_id
                    $stock->update(['coa_id' => $coa->id]);
                }

                $stocks[] = $stock;
            }

            return $stocks;
        });
    }

    /**
     * Process QC sampling: reduce qty_total, create StockMovement 'Sampling'.
     * Now supports conversion tracking.
     *
     * @param  float  $qtyConverted  Qty in lowest unit (gram/ml)
     * @param  float|null  $qtyOriginal  Qty in original unit (kg/L) - optional
     * @param  int|null  $originalUomId  Original UOM ID - optional
     *
     * @throws Exception
     */
    public function processSampling(
        Stock $stock,
        float $qtyConverted,
        int $userId,
        ?float $qtyOriginal = null,
        ?int $originalUomId = null
    ): void {
        DB::transaction(function () use ($stock, $qtyConverted, $userId, $qtyOriginal, $originalUomId) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($stock->id);

            if ($qtyConverted <= 0) {
                throw new Exception('Jumlah sampling harus lebih dari 0.');
            }

            if ($qtyConverted > $locked->qty_total) {
                throw new Exception("Jumlah sampling ({$qtyConverted}) melebihi qty_total ({$locked->qty_total}).");
            }

            if (! in_array($locked->status_qc, ['Check QC', 'Karantina'])) {
                throw new Exception("Sampling hanya dapat dilakukan pada stok berstatus 'Check QC' atau 'Karantina'. Status saat ini: {$locked->status_qc}.");
            }

            $locked->qty_total -= $qtyConverted;
            $locked->last_updated = now();
            $locked->save();

            // Jika tidak ada tracking konversi, gunakan satuan stok sebagai default.
            $originalQty = $qtyOriginal ?? $qtyConverted;
            $originalUom = $originalUomId ?? $locked->original_uom_id ?? $locked->uom_id;
            $convertedUom = $locked->converted_uom_id ?? $locked->uom_id;

            StockMovement::create([
                'stock_id' => $locked->id,
                'transaction_date' => now()->toDateString(),
                'batch_number' => $locked->batch_number,
                'movement_type' => 'Sampling',
                'qty_change' => -$qtyConverted,
                'original_uom_id' => $originalUom,
                'converted_uom_id' => $convertedUom,
                'original_qty' => $originalQty,
                'converted_qty' => $qtyConverted,
                'reference_no' => null,
                'notes' => null,
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Update QC status and recalculate qty_available accordingly.
     *
     * @throws Exception
     */
    public function updateQcStatus(Stock $stock, string $status, int $userId): void
    {
        $allowed = ['Release', 'Tolak', 'Karantina'];

        if (! in_array($status, $allowed)) {
            throw new Exception("Status QC tidak valid: '{$status}'. Harus salah satu dari: ".implode(', ', $allowed).'.');
        }

        DB::transaction(function () use ($stock, $status) {
            $stock->status_qc = $status;

            if ($stock->ignoresQcGate()) {
                // Produk jadi: status QC tidak mengubah qty tersedia.
                $stock->qty_available = max(0, $stock->qty_total - $stock->qty_reserved);
            } elseif ($status === 'Release') {
                $stock->qty_available = max(0, $stock->qty_total - $stock->qty_reserved);
            } elseif ($status === 'Tolak') {
                $stock->qty_available = 0;
            } elseif ($status === 'Karantina') {
                $stock->qty_available = 0;
            }

            $stock->last_updated = now();
            $stock->save();
        });
    }

    /**
     * Book (reserve) stock for PPIC. Returns the created StockReserve.
     *
     * @throws Exception
     */
    public function bookStock(Stock $stock, float $qty, string $referenceNo, string $keterangan, int $userId): StockReserve
    {
        return DB::transaction(function () use ($stock, $qty, $referenceNo, $keterangan, $userId) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($stock->id);

            if (! $locked->ignoresQcGate() && $locked->status_qc !== 'Release') {
                throw new Exception("Stok tidak dapat dibooking karena status QC: {$locked->status_qc}.");
            }

            if ($qty <= 0) {
                throw new Exception('Jumlah booking harus lebih dari 0.');
            }

            if ($qty > $locked->qty_available) {
                throw new Exception("Stok tidak mencukupi untuk dibooking. Tersedia: {$locked->qty_available}.");
            }

            if ($locked->expiry_date !== null && Carbon::parse($locked->expiry_date)->isPast()) {
                throw new Exception('Stok tidak dapat dibooking karena sudah kadaluwarsa.');
            }

            $locked->qty_reserved += $qty;
            $locked->qty_available -= $qty;
            $locked->last_updated = now();
            $locked->save();

            // Ambil UOM tracking dari stock
            // converted_uom_id = satuan terkecil (gram, ml) — sama dengan satuan qty_number
            // original_uom_id  = satuan asli sebelum konversi (kg, L)
            $convertedUomId = $locked->converted_uom_id ?? $locked->uom_id;
            $originalUomId = $locked->original_uom_id ?? $locked->uom_id;

            // Hitung original_qty: konversi balik dari qty (gram) ke satuan asli (kg)
            // Jika tidak ada data konversi, gunakan qty langsung
            $originalQty = $qty;
            if (
                $locked->converted_qty > 0 &&
                $locked->original_qty > 0 &&
                $locked->original_uom_id !== $locked->converted_uom_id
            ) {
                // Rasio: original_qty / converted_qty = faktor konversi
                $ratio = $locked->original_qty / $locked->converted_qty;
                $originalQty = round($qty * $ratio, 3);
            }

            return StockReserve::create([
                'stock_id' => $locked->id,
                'qty_number' => $qty,
                'original_uom_id' => $originalUomId,
                'converted_uom_id' => $convertedUomId,
                'original_qty' => $originalQty,
                'converted_qty' => $qty,
                'requester_id' => $userId,
                'status' => 'Pending',
                'reference_no' => $referenceNo,
                'keterangan' => $keterangan,
            ]);
        });
    }

    /**
     * Cancel a pending booking: restore qty_available, reduce qty_reserved.
     *
     * @throws Exception
     */
    public function cancelBooking(StockReserve $reserve, int $userId): void
    {
        DB::transaction(function () use ($reserve) {
            if ($reserve->status !== 'Pending') {
                throw new Exception("Booking tidak dapat dibatalkan karena statusnya bukan 'Pending'. Status saat ini: {$reserve->status}.");
            }

            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);

            $locked->qty_reserved -= $reserve->qty_number;
            $locked->qty_available += $reserve->qty_number;
            $locked->last_updated = now();
            $locked->save();

            $reserve->delete();
        });
    }

    /**
     * Hitung original_qty dari qty converted berdasarkan rasio konversi di stok.
     * Misal: stok masuk 10 kg (original) = 10000 gr (converted)
     * Jika keluar 500 gr → original = 500 * (10/10000) = 0.5 kg
     */
    private function calcOriginalQty(Stock $stock, float $qtyConverted): float
    {
        if (
            $stock->converted_qty > 0 &&
            $stock->original_qty > 0 &&
            $stock->original_uom_id !== $stock->converted_uom_id
        ) {
            $ratio = $stock->original_qty / $stock->converted_qty;

            return round($qtyConverted * $ratio, 3);
        }

        return $qtyConverted;
    }

    /**
     * Release stock from an existing booking (PPIC → Gudang).
     *
     * Alur qty:
     *   - Saat bookStock:   qty_available -= qty, qty_reserved += qty  (stok "dipesan")
     *   - Saat releaseStock: qty_reserved -= qty, qty_total -= qty     (stok fisik keluar)
     *   - qty_available TIDAK diubah lagi di sini karena sudah dikurangi saat booking.
     *
     * Jika qty keluar < qty booking (partial), sisa booking dikembalikan ke qty_available.
     *
     * @throws Exception
     */
    public function releaseStock(StockReserve $reserve, float $qty, string $referenceNo, int $userId, ?string $notes = null, ?string $transactionDate = null): void
    {
        $date = $transactionDate ?? now()->toDateString();
        DB::transaction(function () use ($reserve, $qty, $referenceNo, $userId, $notes, $date) {
            if ($reserve->status !== 'Pending') {
                throw new Exception("Pengeluaran tidak dapat diproses karena status booking bukan 'Pending'. Status saat ini: {$reserve->status}.");
            }

            if ($qty <= 0) {
                throw new Exception('Jumlah pengeluaran harus lebih dari 0.');
            }

            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);

            $tech = IngredientsTechnical::where('is_unlimited', true)
                ->where('id', $locked->item_id)
                ->first();

            // Jika actual qty > booking, kelebihan diambil dari qty_available
            $excess = max(0, $qty - $reserve->qty_number);
            if ($excess > 0) {
                $availableForExcess = $locked->qty_available + $reserve->qty_number;
                if ($excess > $availableForExcess) {
                    if ($tech) {
                        $this->stockAutoCreate->ensureStock($tech->ingredient_master_id, $qty);
                        $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);
                    } else {
                        throw new Exception("Stok tersedia tidak mencukupi untuk kelebihan {$excess} dari booking.");
                    }
                }
            }

            $sisa = max(0, $reserve->qty_number - $qty);

            // Stok fisik keluar
            if (! $tech) {
                $locked->qty_total -= $qty;
            }
            $locked->qty_reserved -= $reserve->qty_number;

            // Jika partial (keluar < booking), kembalikan sisa ke qty_available
            if ($sisa > 0) {
                $locked->qty_available += $sisa;
            }
            // Jika kelebihan (keluar > booking), ambil dari qty_available
            if ($excess > 0) {
                $locked->qty_available -= $excess;
            }

            $locked->last_updated = now();
            $locked->save();

            // Hitung konversi untuk movement record
            $originalQty = $this->calcOriginalQty($locked, $qty);
            $originalUomId = $locked->original_uom_id ?? $locked->uom_id;
            $convertedUomId = $locked->converted_uom_id ?? $locked->uom_id;

            $partialNote = $sisa > 0 ? "Partial release. Sisa {$sisa} dikembalikan ke stok." : null;
            $finalNotes = implode(' ', array_filter([$notes, $partialNote])) ?: null;

            StockMovement::create([
                'stock_id' => $locked->id,
                'transaction_date' => $date,
                'batch_number' => $locked->batch_number,
                'movement_type' => 'Keluar',
                'qty_change' => -$qty,
                'original_uom_id' => $originalUomId,
                'converted_uom_id' => $convertedUomId,
                'original_qty' => $originalQty,
                'converted_qty' => $qty,
                'reference_no' => $referenceNo,
                'referensi_product' => $reserve->referensi_product,
                'product_id' => $reserve->product_id,
                'stock_reserve_id' => $reserve->id,
                'notes' => $finalNotes,
                'created_by' => $userId,
            ]);

            $reserve->status = 'Consumed';
            $reserve->save();
        });
    }

    /**
     * Correct an already-consumed release: adjust stock by the difference between old total and new qty.
     *
     * @throws Exception
     */
    public function correctRelease(StockReserve $reserve, float $newQty, string $referenceNo, int $userId, ?string $notes = null, ?string $transactionDate = null): void
    {
        if ($reserve->status !== 'Consumed') {
            throw new Exception('Koreksi hanya untuk booking yang sudah dikeluarkan (Consumed).');
        }

        // Hitung total yg sudah diturunkan (SUM semua movement untuk reserve ini)
        $totalReleased = (float) StockMovement::where('stock_reserve_id', $reserve->id)
            ->where('movement_type', 'Keluar')
            ->sum('converted_qty');

        if ($totalReleased <= 0) {
            throw new Exception('Tidak ditemukan movement pengeluaran untuk booking ini.');
        }

        $diff = $newQty - $totalReleased;

        if (abs($diff) < 0.001) {
            return; // no change
        }

        $date = $transactionDate ?? now()->toDateString();
        DB::transaction(function () use ($reserve, $diff, $totalReleased, $newQty, $referenceNo, $userId, $notes, $date) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);

            // Cek ketersediaan stok untuk koreksi tambahan
            if ($diff > 0 && $locked->qty_available < $diff) {
                throw new Exception("Stok tersedia tidak mencukupi untuk koreksi penambahan {$diff}.");
            }

            // Adjust stock
            $locked->qty_total -= $diff;
            $locked->qty_available -= $diff;
            $locked->last_updated = now();
            $locked->save();

            $originalQty = $this->calcOriginalQty($locked, $newQty);
            $originalUomId = $locked->original_uom_id ?? $locked->uom_id;

            // Create correction movement with the diff
            StockMovement::create([
                'stock_id' => $locked->id,
                'transaction_date' => $date,
                'batch_number' => $locked->batch_number,
                'movement_type' => 'Keluar',
                'qty_change' => -$diff,
                'original_uom_id' => $originalUomId,
                'converted_uom_id' => $locked->uom_id,
                'original_qty' => $originalQty,
                'converted_qty' => $diff,
                'reference_no' => $referenceNo,
                'referensi_product' => $reserve->referensi_product,
                'product_id' => $reserve->product_id,
                'stock_reserve_id' => $reserve->id,
                'notes' => ($notes ? $notes.' ' : '')."(Koreksi: {$totalReleased} → {$newQty})",
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Direct release (e.g. RND request): only reduces qty_available, no reservation involved.
     *
     * @throws Exception
     */
    public function directRelease(Stock $stock, float $qty, string $referenceNo, int $userId, ?string $notes = null, ?string $transactionDate = null): void
    {
        $date = $transactionDate ?? now()->toDateString();
        DB::transaction(function () use ($stock, $qty, $referenceNo, $userId, $notes, $date) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($stock->id);

            $tech = IngredientsTechnical::where('is_unlimited', true)
                ->where('id', $locked->item_id)
                ->first();

            if (!$locked->canReleaseManually()) {
                throw new Exception("Stok tidak dapat dikeluarkan karena status QC: {$locked->qc_status_display}.");
            }

            if ($qty <= 0) {
                throw new Exception('Jumlah pengeluaran harus lebih dari 0.');
            }

            if ($qty > $locked->qty_available) {
                if ($tech) {
                    $this->stockAutoCreate->ensureStock($tech->ingredient_master_id, $qty);
                    $locked = Stock::lockForUpdate()->findOrFail($stock->id);
                } else {
                    throw new Exception("Stok tidak mencukupi. Tersedia: {$locked->qty_available}.");
                }
            }

            if ($locked->expiry_date !== null && Carbon::parse($locked->expiry_date)->isPast()) {
                if ($tech) {
                    $this->stockAutoCreate->ensureStock($tech->ingredient_master_id, $qty);
                    $locked = Stock::lockForUpdate()->findOrFail($stock->id);
                } else {
                    throw new Exception('Stok tidak dapat dikeluarkan karena sudah kadaluwarsa.');
                }
            }

            $locked->qty_available -= $qty;
            if (! $tech) {
                $locked->qty_total -= $qty;
            }
            $locked->last_updated = now();
            $locked->save();

            // Hitung konversi untuk movement record
            $originalQty = $this->calcOriginalQty($locked, $qty);
            $originalUomId = $locked->original_uom_id ?? $locked->uom_id;
            $convertedUomId = $locked->converted_uom_id ?? $locked->uom_id;

            StockMovement::create([
                'stock_id' => $locked->id,
                'transaction_date' => $date,
                'batch_number' => $locked->batch_number,
                'movement_type' => 'Keluar',
                'qty_change' => -$qty,
                'original_uom_id' => $originalUomId,
                'converted_uom_id' => $convertedUomId,
                'original_qty' => $originalQty,
                'converted_qty' => $qty,
                'reference_no' => $referenceNo,
                'notes' => $notes,
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Process return/reject stock: reduce qty_total and qty_available, create StockMovement 'Reject'.
     *
     * @throws Exception
     */
    public function returnStock(Stock $stock, float $qty, string $referenceNo, string $reason, int $userId): void
    {
        DB::transaction(function () use ($stock, $qty, $referenceNo, $reason, $userId) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($stock->id);

            if ($qty <= 0) {
                throw new Exception('Jumlah retur harus lebih dari 0.');
            }

            if ($qty > $locked->qty_total) {
                throw new Exception("Jumlah retur ({$qty}) melebihi qty_total ({$locked->qty_total}).");
            }

            // Kurangi qty_total dan qty_available
            $locked->qty_total -= $qty;

            // Jika status Release, kurangi juga qty_available
            if ($locked->status_qc === 'Release' || $locked->ignoresQcGate()) {
                $locked->qty_available = max(0, $locked->qty_available - $qty);
            }

            // Stok habis → available pasti 0. status_qc TIDAK diubah:
            // vonis QC hanya boleh berubah lewat updateQcStatus().
            if ($locked->qty_total <= 0) {
                $locked->qty_available = 0;
            }

            $locked->last_updated = now();
            $locked->save();

            // Buat StockMovement 'Reject'
            StockMovement::create([
                'stock_id' => $locked->id,
                'transaction_date' => now()->toDateString(),
                'batch_number' => $locked->batch_number,
                'movement_type' => 'Reject',
                'qty_change' => -$qty,
                'original_uom_id' => $locked->original_uom_id,
                'converted_uom_id' => $locked->converted_uom_id,
                'original_qty' => $locked->original_qty,
                'converted_qty' => $qty,
                'reference_no' => $referenceNo,
                'notes' => $reason,
                'created_by' => $userId,
            ]);
        });
    }

    /**
     * Reverse return/reject: restore qty_total and qty_available (when retur is cancelled).
     *
     * @throws Exception
     */
    public function reverseReturn(Stock $stock, float $qty, string $referenceNo, int $userId): void
    {
        DB::transaction(function () use ($stock, $qty, $referenceNo, $userId) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($stock->id);

            if ($qty <= 0) {
                throw new Exception('Jumlah reversal harus lebih dari 0.');
            }

            // Kembalikan qty_total
            $locked->qty_total += $qty;

            // status_qc TIDAK diubah — vonis QC asli (Release/Tolak/Karantina/Check QC)
            // dipertahankan persis seperti sebelum retur terjadi.

            // Jika status Release, kembalikan juga qty_available.
            // Status non-Release memang selalu qty_available = 0, jadi tidak perlu restorasi.
            if ($locked->status_qc === 'Release' || $locked->ignoresQcGate()) {
                $locked->qty_available += $qty;
            }

            $locked->last_updated = now();
            $locked->save();

            // Buat StockMovement 'Masuk' untuk reversal
            StockMovement::create([
                'stock_id' => $locked->id,
                'transaction_date' => now()->toDateString(),
                'batch_number' => $locked->batch_number,
                'movement_type' => 'Masuk',
                'qty_change' => $qty,
                'original_uom_id' => $locked->original_uom_id,
                'converted_uom_id' => $locked->converted_uom_id,
                'original_qty' => $locked->original_qty,
                'converted_qty' => $qty,
                'reference_no' => $referenceNo,
                'notes' => 'Reversal retur: '.$referenceNo,
                'created_by' => $userId,
            ]);
        });
    }

    public function reverseRelease(StockReserve $reserve, int $userId, ?string $notes = null): void
    {
        $movements = StockMovement::where('stock_reserve_id', $reserve->id)
            ->where('movement_type', 'Keluar')
            ->get();

        if ($movements->isEmpty()) {
            return;
        }

        $date = now()->toDateString();
        DB::transaction(function () use ($reserve, $movements, $userId, $notes, $date) {
            foreach ($movements as $mov) {
                $locked = Stock::lockForUpdate()->find($mov->stock_id);
                if (! $locked) {
                    continue;
                }

                $qty = (float) $mov->converted_qty;

                $isUnlimited = $locked->item_type === 'IngredientsTechnical'
                    && IngredientsTechnical::where('id', $locked->item_id)
                        ->where('is_unlimited', true)->exists();

                if (! $isUnlimited) {
                    $locked->qty_total += $qty;
                }
                $locked->qty_available += $qty;
                $locked->qty_reserved += $reserve->qty_number;
                $locked->last_updated = now();
                $locked->save();

                StockMovement::create([
                    'stock_id' => $locked->id,
                    'transaction_date' => $date,
                    'batch_number' => $locked->batch_number,
                    'movement_type' => 'Masuk',
                    'qty_change' => $qty,
                    'original_uom_id' => $mov->original_uom_id,
                    'converted_uom_id' => $mov->converted_uom_id,
                    'original_qty' => $mov->original_qty,
                    'converted_qty' => $qty,
                    'reference_no' => $mov->reference_no,
                    'stock_reserve_id' => $reserve->id,
                    'notes' => $notes ?: 'Pembatalan pengeluaran',
                    'created_by' => $userId,
                ]);

                $mov->delete();
            }

            $reserve->status = 'Pending';
            $reserve->save();
        });
    }

    /**
     * Adjust qty of a stock reserve (Pending or Consumed) and update stock accordingly.
     *
     * Pending: adjusts qty_available and qty_reserved on stock, creates 'Adjust' movement.
     * Consumed: adjusts qty_total and qty_available on stock, updates existing 'Keluar' movement.
     *
     * @throws Exception
     */
    public function adjustReserveQty(StockReserve $reserve, float $newQty, string $referenceNo, int $userId, ?string $notes = null): void
    {
        $oldQty = (float) $reserve->qty_number;
        $diff = $newQty - $oldQty;

        if (abs($diff) < 0.001) {
            return;
        }

        DB::transaction(function () use ($reserve, $oldQty, $newQty, $diff, $notes) {
            /** @var Stock $locked */
            $locked = Stock::lockForUpdate()->findOrFail($reserve->stock_id);

            if ($reserve->status === 'Pending') {
                if ($diff > 0 && $locked->qty_available < $diff) {
                    throw new Exception("Stok tidak mencukupi untuk adjust. Tersedia: {$locked->qty_available}, diperlukan tambahan: {$diff}.");
                }

                $locked->qty_reserved += $diff;
                $locked->qty_available -= $diff;
                $locked->last_updated = now();
                $locked->save();

                // Pending: tidak perlu buat movement (belum ada Keluar)

            } elseif ($reserve->status === 'Consumed') {
                if ($diff > 0 && $locked->qty_available < $diff) {
                    throw new Exception("Stok tidak mencukupi untuk koreksi penambahan {$diff}.");
                }

                $locked->qty_total -= $diff;
                $locked->qty_available -= $diff;
                $locked->last_updated = now();
                $locked->save();

                // Consumed: update existing 'Keluar' movement agar "Diturunkan" ikut berubah
                $keluarMovement = StockMovement::where('stock_reserve_id', $reserve->id)
                    ->where('movement_type', 'Keluar')
                    ->first();

                if ($keluarMovement) {
                    $newConvertedQty = (float) $keluarMovement->converted_qty + $diff;
                    $keluarMovement->converted_qty = $newConvertedQty;
                    $keluarMovement->qty_change = -$newConvertedQty;
                    $keluarMovement->original_qty = $this->calcOriginalQty($locked, $newConvertedQty);
                    $keluarMovement->notes = ($notes ? $notes.' ' : '')."(Adjust: {$oldQty} → {$newQty})";
                    $keluarMovement->save();
                }
            }

            // Update reserve fields
            $originalQty = $this->calcOriginalQty($locked, $newQty);
            $reserve->qty_number = $newQty;
            $reserve->converted_qty = $newQty;
            $reserve->original_qty = $originalQty;
            $reserve->save();
        });
    }
}
