<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index pendukung pencarian "No Batch" di form QC Ruahan (select2 infinite scroll).
 * Tanpa index, query keyset pada t_production_items.batch_no akan full scan saat data besar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_production_items', function (Blueprint $table) {
            $table->index('batch_no', 't_production_items_batch_no_index');
        });

        Schema::table('t_mixing_qc', function (Blueprint $table) {
            $table->index(['batch_no', 'mixing_id'], 't_mixing_qc_batch_no_mixing_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('t_mixing_qc', function (Blueprint $table) {
            $table->dropIndex('t_mixing_qc_batch_no_mixing_id_index');
        });

        Schema::table('t_production_items', function (Blueprint $table) {
            $table->dropIndex('t_production_items_batch_no_index');
        });
    }
};
