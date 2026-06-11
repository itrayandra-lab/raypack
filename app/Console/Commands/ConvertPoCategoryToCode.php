<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\MasterData\Attribute;
use App\Models\MasterData\AttributeGroup;

class ConvertPoCategoryToCode extends Command
{
    protected $signature = 'po-category:convert-to-code';
    protected $description = 'Konversi po_category dari attribute ID ke attribute code';

    private array $idToCode = [];

    public function handle()
    {
        if (!Schema::hasTable('t_purchase_orders')) {
            $this->error('Tabel t_purchase_orders tidak ditemukan.');
            return 1;
        }

        $this->loadAttributeMappings();
        $this->alterColumnType();
        $this->convertData();
        $this->info('Selesai! po_category sekarang menyimpan attribute code.');
        return 0;
    }

    private function loadAttributeMappings(): void
    {
        $group = AttributeGroup::where('code', 'SLS_CATEGORY')->first();
        if (!$group) {
            $this->warn('Group SLS_CATEGORY tidak ditemukan.');
            return;
        }

        $attrs = Attribute::where('group_id', $group->id)->get();
        foreach ($attrs as $a) {
            $this->idToCode[$a->id] = $a->code;
        }
    }

    private function alterColumnType(): void
    {
        $sampleId = DB::table('t_purchase_orders')->value('po_category');
        if ($sampleId !== null && !is_numeric($sampleId)) {
            $this->info('Kolom po_category sudah bertipe string, skip alter.');
            return;
        }

        $this->info('Mengubah tipe kolom po_category dari integer ke string...');
        DB::statement('ALTER TABLE t_purchase_orders MODIFY po_category VARCHAR(20) DEFAULT NULL');
        $this->info('Kolom berhasil diubah.');
    }

    private function convertData(): void
    {
        $orders = DB::table('t_purchase_orders')->select('id', 'po_category')->get();
        $updated = 0;
        $skipped = 0;

        foreach ($orders as $order) {
            $oldId = $order->po_category;
            if ($oldId === null || $oldId === '' || !is_numeric($oldId)) {
                $skipped++;
                continue;
            }

            $code = null;
            if (isset($this->idToCode[(int)$oldId])) {
                $code = $this->idToCode[(int)$oldId];
            } else {
                $attr = Attribute::find((int)$oldId);
                $code = $attr?->code;
            }

            if (!$code) {
                $this->warn("ID {$oldId} (PO #{$order->id}) tidak punya attribute code. Dilewati.");
                $skipped++;
                continue;
            }

            DB::table('t_purchase_orders')->where('id', $order->id)->update(['po_category' => $code]);
            $updated++;
        }

        $this->info("{$updated} PO diupdate, {$skipped} PO dilewati.");
    }
}
