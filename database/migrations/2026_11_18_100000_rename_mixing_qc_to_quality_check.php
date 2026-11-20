<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * t_mixing_qc* -> t_quality_check* (umum: ruahan, mixing, bahan baku, kemasan, produk jadi).
 * mixing_id diganti pasangan context_type/context_id + kolom type (jenis lembar):
 *   BULK (ruahan)  -> ProductionItem / t_production_items.id
 *   MIXING         -> Mixing / t_mixing.id
 *   RAW_MATERIAL, PACKAGING -> Stock / t_stock.id
 *   FINISHED_GOOD  -> ProductionItem / t_production_items.id
 */
return new class extends Migration
{
    private array $renames = [
        't_mixing_qc' => 't_quality_check',
        't_mixing_qc_item' => 't_quality_check_item',
        't_mixing_qc_visco' => 't_quality_check_visco',
        't_mixing_qc_record' => 't_quality_check_record',
        't_mixing_qc_item_record' => 't_quality_check_item_record',
    ];

    public function up(): void
    {
        foreach ($this->renames as $old => $new) {
            Schema::rename($old, $new);
        }

        Schema::table('t_quality_check_record', function (Blueprint $table) {
            $table->string('context_type', 50)->nullable()->after('mixing_id');
            $table->unsignedBigInteger('context_id')->nullable()->after('context_type');
        });
        foreach (['t_quality_check', 't_quality_check_record'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('type', 30)->nullable()->after('id');
            });

            DB::statement("UPDATE {$t} SET type = 'MIXING', context_type = 'Mixing', context_id = mixing_id WHERE mixing_id IS NOT NULL");
            DB::statement("UPDATE {$t} q SET q.type = 'BULK', q.context_type = 'ProductionItem',
                q.context_id = (SELECT MIN(p.id) FROM t_production_items p WHERE p.batch_no = q.batch_no)
                WHERE q.mixing_id IS NULL AND q.context_type IS NULL");
            DB::statement("UPDATE {$t} SET type = 'RAW_MATERIAL' WHERE context_type = 'Stock' AND type IS NULL");
        }

        Schema::table('t_quality_check', function (Blueprint $table) {
            $table->dropIndex('t_mixing_qc_batch_no_mixing_id_index');
            $table->dropForeign('t_mixing_qc_mixing_id_foreign');
            $table->dropColumn('mixing_id');
            $table->index(['type', 'batch_no'], 't_quality_check_type_batch_no_index');
        });
        Schema::table('t_quality_check_record', function (Blueprint $table) {
            $table->dropForeign('t_mixing_qc_record_mixing_id_foreign');
            $table->dropColumn('mixing_id');
            $table->index(['type', 'batch_no'], 't_quality_check_record_type_batch_no_index');
            $table->index(['context_type', 'context_id'], 't_quality_check_record_context_index');
        });
    }

    public function down(): void
    {
        foreach (['t_quality_check' => 't_mixing_qc', 't_quality_check_record' => 't_mixing_qc_record'] as $t => $old) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->dropIndex($t . '_type_batch_no_index');
                $table->unsignedBigInteger('mixing_id')->nullable()->after('id');
            });
            DB::statement("UPDATE {$t} SET mixing_id = context_id WHERE type = 'MIXING'");
            DB::statement("DELETE FROM {$t} WHERE type NOT IN ('MIXING', 'BULK')");
            Schema::table($t, function (Blueprint $table) {
                $table->foreign('mixing_id')->references('id')->on('t_mixing')->nullOnDelete();
                $table->dropColumn('type');
            });
        }
        Schema::table('t_quality_check_record', function (Blueprint $table) {
            $table->dropIndex('t_quality_check_record_context_index');
            $table->dropColumn(['context_type', 'context_id']);
        });
        Schema::table('t_quality_check', function (Blueprint $table) {
            $table->index(['batch_no', 'mixing_id'], 't_mixing_qc_batch_no_mixing_id_index');
        });

        foreach (array_reverse($this->renames) as $new => $old) {
            Schema::rename($old, $new);
        }
    }
};
