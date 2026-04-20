<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Pre-load semua user untuk resolve nama
        $userMap = DB::table('users')->pluck('name', 'id')->toArray();

        $items = DB::table('t_sample_delivery_item')
            ->whereNotNull('feedback_notes')
            ->where('feedback_notes', '!=', '')
            ->get(['id', 'feedback_notes', 'feedback_by', 'feedback_date']);

        foreach ($items as $item) {
            $decoded = json_decode($item->feedback_notes, true);

            // Sudah JSON array — pastikan field 'name' terisi
            if (is_array($decoded)) {
                $changed = false;
                foreach ($decoded as &$entry) {
                    if (empty($entry['name']) && !empty($entry['by'])) {
                        $entry['name'] = $userMap[$entry['by']] ?? ('User #' . $entry['by']);
                        $changed = true;
                    }
                }
                unset($entry);
                if ($changed) {
                    DB::table('t_sample_delivery_item')
                        ->where('id', $item->id)
                        ->update(['feedback_notes' => json_encode($decoded)]);
                }
                continue;
            }

            // Plain text lama → konversi ke JSON array dengan nama
            $byId   = $item->feedback_by;
            $byName = $byId ? ($userMap[$byId] ?? ('User #' . $byId)) : '-';

            $json = json_encode([[
                'note' => $item->feedback_notes,
                'by'   => $byId,
                'name' => $byName,
                'at'   => $item->feedback_date ?? now(),
            ]]);

            DB::table('t_sample_delivery_item')
                ->where('id', $item->id)
                ->update(['feedback_notes' => $json]);
        }
    }

    public function down(): void
    {
        $items = DB::table('t_sample_delivery_item')
            ->whereNotNull('feedback_notes')
            ->get(['id', 'feedback_notes']);

        foreach ($items as $item) {
            $decoded = json_decode($item->feedback_notes, true);
            if (!is_array($decoded) || empty($decoded)) continue;

            $last = end($decoded);
            DB::table('t_sample_delivery_item')
                ->where('id', $item->id)
                ->update(['feedback_notes' => $last['note'] ?? '']);
        }
    }
};
