<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillDeliveryNotePoItem extends Command
{
    protected $signature = 'sj:backfill-po-item
        {--dry-run : Hanya tampilkan rencana, jangan mengubah database}
        {--chunk=200 : Jumlah baris yang diproses per batch}';

    protected $description = 'Isi t_delivery_note_item.po_item_id dari baris PO asal pada Surat Jalan lama';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $chunkSize = max(1, (int) $this->option('chunk'));

        $this->info($dryRun
            ? 'MODE DRY-RUN — tidak ada data yang akan diubah.'
            : 'MODE UPDATE — po_item_id akan diisi.');

        $stats = [
            'scanned'   => 0,
            'planned'   => 0,
            'updated'   => 0,
            'no_key'    => 0,
            'no_match'  => 0,
            'ambiguous' => 0,
        ];

        $updates = [];
        $problems = [];

        $query = DB::table('t_delivery_note_item as dni')
            ->join('t_delivery_note as dn', 'dn.id', '=', 'dni.delivery_note_id')
            ->whereNotNull('dn.po_id')
            ->whereNull('dni.po_item_id')
            ->select([
                'dni.id as item_id',
                'dn.sj_no',
                'dn.po_id',
                'dni.item_type',
                'dni.item_id as master_item_id',
                'dni.product_id',
                'dni.nama_produk',
                'dni.qty_po',
            ]);

        $query->chunkById($chunkSize, function ($rows) use (&$stats, &$updates, &$problems) {
            $poIds = $rows->pluck('po_id')->filter()->unique()->values();

            if ($poIds->isEmpty()) {
                return;
            }

            // Ambil semua kandidat PO item untuk batch ini sekaligus (hindari query di loop).
            $candidates = DB::table('t_purchase_orders_items as poi')
                ->leftJoin('m_uom as u', 'u.id', '=', 'poi.uom_id')
                ->whereIn('poi.purchase_orders_id', $poIds)
                ->select([
                    'poi.id',
                    'poi.purchase_orders_id',
                    'poi.item_type',
                    'poi.product_id',
                    'poi.item_id',
                    'poi.qty',
                    'poi.netto',
                    'u.symbol as uom_symbol',
                ])
                ->get()
                ->filter(fn ($poi) => $this->candidateKey($poi) !== null)
                ->groupBy(fn ($poi) => $this->candidateKey($poi));

            foreach ($rows as $row) {
                $stats['scanned']++;

                $key = $this->rowKey($row);
                if ($key === null) {
                    $stats['no_key']++;
                    $problems[] = $this->problemRow($row, 'Tidak ada master id yang bisa dipakai', collect());
                    continue;
                }

                $kandidatAwal = $candidates->get($key, collect())->values();
                $jumlahKandidatAwal = $kandidatAwal->count();

                $pool = collect();
                $chosen = $this->resolveCandidate($row, $kandidatAwal, $pool);

                if ($chosen === null) {
                    if ($pool->isEmpty()) {
                        $stats['no_match']++;
                        $problems[] = $this->problemRow($row, 'Tidak ada PO item yang cocok', $pool);
                    } else {
                        $stats['ambiguous']++;
                        $problems[] = $this->problemRow($row, 'Masih ambigu setelah filter qty_po / netto', $pool);
                    }
                    continue;
                }

                $updates[] = [
                    'id'              => $row->item_id,
                    'po_item_id'      => $chosen->id,
                    'sj_no'           => $row->sj_no,
                    'po_id'           => $row->po_id,
                    'nama_produk'     => $row->nama_produk,
                    'qty_po'          => $row->qty_po,
                    'alasan_pilihan'  => $jumlahKandidatAwal === 1
                        ? 'kandidat unik'
                        : 'qty_po / netto',
                ];
            }
        }, 'dni.id', 'item_id');

        $stats['planned'] = count($updates);

        if (! empty($updates)) {
            $sample = array_map(fn ($u) => [
                'id SJ item' => $u['id'],
                'No SJ'      => $u['sj_no'],
                'PO'         => $u['po_id'],
                'Produk'     => $u['nama_produk'],
                'qty_po'     => $u['qty_po'],
                'po_item_id' => $u['po_item_id'],
                'Alasan'     => $u['alasan_pilihan'],
            ], array_slice($updates, 0, 30));

            $this->line('');
            $this->info('Contoh baris yang akan diisi' . (count($updates) > 30 ? ' (30 dari ' . count($updates) . ')' : '') . ':');
            $this->table(['id SJ item', 'No SJ', 'PO', 'Produk', 'qty_po', 'po_item_id', 'Alasan'], $sample);
        }

        if (! empty($problems)) {
            $this->line('');
            $this->warn('Baris yang tidak diisi otomatis:');
            $this->table(
                ['id SJ item', 'No SJ', 'Produk', 'qty_po', 'Alasan', 'Kandidat'],
                array_map(fn ($p) => [
                    'id SJ item' => $p['id'],
                    'No SJ'      => $p['sj_no'],
                    'Produk'     => $p['nama_produk'],
                    'qty_po'     => $p['qty_po'],
                    'Alasan'     => $p['alasan'],
                    'Kandidat'   => $p['kandidat'],
                ], $problems)
            );
        }

        if (! $dryRun && ! empty($updates)) {
            $stats['updated'] = DB::transaction(function () use ($updates) {
                $total = 0;

                foreach ($updates as $update) {
                    // whereNull Menghindari menimpa nilai yang sudah diisi proses lain.
                    $total += DB::table('t_delivery_note_item')
                        ->where('id', $update['id'])
                        ->whereNull('po_item_id')
                        ->update([
                            'po_item_id' => $update['po_item_id'],
                            'updated_at' => now(),
                        ]);
                }

                return $total;
            });
        }

        $this->line('');
        $this->info("Dibaca: {$stats['scanned']} baris dengan po_id dan po_item_id kosong.");
        $this->info("Rencana pengisian: {$stats['planned']} baris.");
        $this->info("Tanpa master id: {$stats['no_key']}; tanpa kandidat: {$stats['no_match']}; ambigu: {$stats['ambiguous']}.");

        if ($dryRun) {
            $this->warn('Dry-run selesai. Jalankan tanpa --dry-run untuk menyimpan perubahan.');
        } else {
            $this->info("Selesai. {$stats['updated']} baris berhasil di-update.");
        }

        return Command::SUCCESS;
    }

    private function candidateKey(object $poi): ?string
    {
        $type = $this->normalizePoType($poi->item_type ?? null);
        $masterId = $type === 'PRODUCT' ? $poi->product_id : $poi->item_id;

        if ($masterId === null || $masterId === '') {
            return null;
        }

        return $poi->purchase_orders_id . '|' . $type . ':' . $masterId;
    }

    private function rowKey(object $row): ?string
    {
        $type = match (strtolower((string) $row->item_type)) {
            'ingredient' => 'INGREDIENT',
            'packaging'  => 'PACKAGING',
            default      => 'PRODUCT',
        };

        $masterId = $type === 'PRODUCT' ? $row->product_id : $row->master_item_id;

        if ($masterId === null || $masterId === '') {
            return null;
        }

        return $row->po_id . '|' . $type . ':' . $masterId;
    }

    private function normalizePoType(?string $itemType): string
    {
        return match (strtoupper((string) $itemType)) {
            'INGREDIENT' => 'INGREDIENT',
            'PACKAGING'  => 'PACKAGING',
            default      => 'PRODUCT',
        };
    }

    /**
     * Pilih satu PO item. Pool hasil filter dikembalikan lewat $pool untuk keperluan log.
     */
    private function resolveCandidate(object $row, $candidates, &$pool): ?object
    {
        $pool = $candidates->values();

        if ($pool->count() === 1) {
            return $pool->first();
        }

        if ($pool->isEmpty()) {
            return null;
        }

        // qty_po adalah snapshot qty PO saat SJ dibuat, jadi lebih dipercaya
        // daripada qty PO sekarang yang bisa sudah diubah.
        $qtyMatches = $pool->filter(function ($candidate) use ($row) {
            if ($row->qty_po === null) {
                return false;
            }

            return abs((float) $candidate->qty - (float) $row->qty_po) < 0.001;
        })->values();

        if ($qtyMatches->isNotEmpty()) {
            $pool = $qtyMatches;
        }

        if ($pool->count() === 1) {
            return $pool->first();
        }

        // Kalau masih lebih dari satu, pakai suffix netto + uom pada nama produk
        // yang dibuat searchItems() dari poi.netto dan poi.uom.
        $nameMatches = $pool->filter(function ($candidate) use ($row) {
            if ($candidate->netto === null || ! $candidate->uom_symbol) {
                return false;
            }

            $suffix = $this->formatNetto($candidate->netto) . $candidate->uom_symbol;

            return stripos((string) $row->nama_produk, $suffix) !== false;
        })->values();

        if ($nameMatches->isNotEmpty()) {
            $pool = $nameMatches;
        }

        return $pool->count() === 1 ? $pool->first() : null;
    }

    private function formatNetto($value): string
    {
        $v = (float) $value;

        return ($v == (int) $v)
            ? number_format($v, 0, ',', '.')
            : rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    }

    private function problemRow(object $row, string $alasan, $pool): array
    {
        $kandidat = $pool->map(function ($candidate) {
            $netto = $candidate->netto === null
                ? ''
                : $this->formatNetto($candidate->netto) . ($candidate->uom_symbol ?? '');

            return $candidate->id . ' (qty=' . $candidate->qty . ($netto !== '' ? ', ' . $netto : '') . ')';
        })->implode(' | ');

        return [
            'id'          => $row->item_id,
            'sj_no'       => $row->sj_no,
            'nama_produk' => $row->nama_produk,
            'qty_po'      => $row->qty_po,
            'alasan'      => $alasan,
            'kandidat'    => $kandidat !== '' ? $kandidat : '-',
        ];
    }
}
