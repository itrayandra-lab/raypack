<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Tabel lama (item) di-rename menjadi t_penimbangan_item
        Schema::rename('t_penimbangan', 't_penimbangan_item');

        // 2) Tabel header baru (FK pakai nama eksplisit agar tidak bentrok dgn FK lama t_penimbangan_*)
        Schema::create('t_penimbangan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_item_id');
            $table->unsignedBigInteger('operator_id')->nullable();
            $table->string('status')->default('draft');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->integer('durasi_menit')->default(0);
            $table->timestamps();

            $table->foreign('production_item_id', 't_penimbangan_hdr_production_item_id_foreign')->references('id')->on('t_production_items')->onDelete('cascade');
            $table->foreign('operator_id', 't_penimbangan_hdr_operator_id_foreign')->references('id')->on('users')->onDelete('set null');
        });

        // 3) Tambah FK penimbangan_id pada item
        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->unsignedBigInteger('penimbangan_id')->nullable()->after('production_item_id');
            $table->foreign('penimbangan_id')->references('id')->on('t_penimbangan')->onDelete('cascade');
        });

        // 4) Backfill: buat header per production_item yang punya data / sesi
        $productionItems = DB::table('t_production_items')
            ->select('id', 'penimbangan_status', 'penimbangan_started_at', 'penimbangan_completed_at', 'penimbangan_durasi_menit')
            ->get();

        foreach ($productionItems as $pi) {
            $hasItems = DB::table('t_penimbangan_item')
                ->where('production_item_id', $pi->id)
                ->where('qty_actual', '>', 0)
                ->exists();

            $hasSession = in_array($pi->penimbangan_status, [
                'diproses', 'pending', 'menunggu_qc', 'revisi', 'karantina', 'release', 'reject',
            ]);

            if (!$hasItems && !$hasSession) {
                continue;
            }

            $headerId = DB::table('t_penimbangan')->insertGetId([
                'production_item_id' => $pi->id,
                'operator_id'        => null,
                'status'             => $pi->penimbangan_status ?: 'draft',
                'started_at'         => $pi->penimbangan_started_at,
                'completed_at'       => $pi->penimbangan_completed_at,
                'durasi_menit'       => $pi->penimbangan_durasi_menit ?: 0,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            DB::table('t_penimbangan_item')
                ->where('production_item_id', $pi->id)
                ->update(['penimbangan_id' => $headerId]);

            // Pindahkan aktivitas penimbangan (konteks lama: ProductionItem) ke header
            DB::table('t_operation_activities')
                ->where('context_type', 'App\Models\ProductionItem')
                ->where('context_id', $pi->id)
                ->update([
                    'context_type' => 'App\Models\Penimbangan',
                    'context_id'   => $headerId,
                ]);
        }

        // 5) Drop kolom sesi dari t_production_items
        Schema::table('t_production_items', function (Blueprint $table) {
            $table->dropColumn([
                'penimbangan_status',
                'penimbangan_started_at',
                'penimbangan_completed_at',
                'penimbangan_durasi_menit',
            ]);
        });

        // 6) Drop check_detail_id (sudah digantikan stock_id; semua NULL)
        $fk = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 't_penimbangan_item'
               AND COLUMN_NAME = 'check_detail_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        if ($fk) {
            DB::statement("ALTER TABLE t_penimbangan_item DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }
        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->dropColumn('check_detail_id');
        });
    }

    public function down(): void
    {
        // 1) Kembalikan kolom sesi pada t_production_items
        Schema::table('t_production_items', function (Blueprint $table) {
            $table->enum('penimbangan_status', ['draft', 'diproses', 'pending', 'menunggu_qc', 'revisi', 'karantina', 'release', 'reject'])->default('draft')->after('notes');
            $table->dateTime('penimbangan_started_at')->nullable();
            $table->dateTime('penimbangan_completed_at')->nullable();
            $table->integer('penimbangan_durasi_menit')->nullable();
        });

        // 2) Backfill kolom dari header
        $headers = DB::table('t_penimbangan')->get();
        foreach ($headers as $h) {
            DB::table('t_production_items')->where('id', $h->production_item_id)->update([
                'penimbangan_status'       => $h->status,
                'penimbangan_started_at'   => $h->started_at,
                'penimbangan_completed_at' => $h->completed_at,
                'penimbangan_durasi_menit' => $h->durasi_menit,
            ]);
        }

        // 3) Kembalikan aktivitas ke konteks ProductionItem
        DB::table('t_operation_activities')
            ->where('context_type', 'App\Models\Penimbangan')
            ->update([
                'context_type' => 'App\Models\ProductionItem',
                'context_id'   => DB::raw('(SELECT production_item_id FROM t_penimbangan WHERE t_penimbangan.id = t_operation_activities.context_id)'),
            ]);

        // 4) Drop penimbangan_id, rename item kembali, drop header
        Schema::table('t_penimbangan_item', function (Blueprint $table) {
            $table->dropForeign(['penimbangan_id']);
            $table->dropColumn('penimbangan_id');
            $table->unsignedBigInteger('check_detail_id')->nullable()->after('production_item_id');
        });

        Schema::rename('t_penimbangan_item', 't_penimbangan');
        Schema::dropIfExists('t_penimbangan');
    }
};
