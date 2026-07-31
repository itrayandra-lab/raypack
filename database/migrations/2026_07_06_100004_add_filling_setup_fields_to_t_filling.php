<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->integer('qty_target')->nullable()->after('step');
            $table->string('batch_ruahan')->nullable()->after('berat_ruahan');
            $table->dateTime('tanggal_terima')->nullable()->after('batch_ruahan');
            $table->string('batch_kemasan')->nullable()->after('jenis_kemasan');
            $table->string('batch_tutup')->nullable()->after('batch_kemasan');
            $table->string('batch_label')->nullable()->after('batch_tutup');
            $table->decimal('netto_label', 12, 3)->nullable()->after('uom');
            $table->decimal('netto_target', 12, 3)->nullable()->after('netto_label');
            $table->decimal('toleransi', 12, 3)->nullable()->after('netto_target');
            $table->string('metode_ukur')->default('ml')->after('toleransi');
            $table->integer('output_baik')->nullable()->after('output_pcs');
            $table->json('checklist_data')->nullable()->after('catatan');
        });
    }

    public function down()
    {
        Schema::table('t_filling', function (Blueprint $table) {
            $table->dropColumn([
                'qty_target', 'batch_ruahan', 'tanggal_terima',
                'batch_kemasan', 'batch_tutup', 'batch_label',
                'netto_label', 'netto_target', 'toleransi', 'metode_ukur',
                'output_baik', 'checklist_data',
            ]);
        });
    }
};
