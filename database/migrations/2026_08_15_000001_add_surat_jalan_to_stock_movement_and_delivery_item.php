<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stock_movement', function (Blueprint $table) {
            $table->unsignedBigInteger('surat_jalan_id')->nullable()->after('stock_reserve_id')->comment('FK ke t_delivery_note, pengeluaran atas perintah surat jalan');
            $table->foreign('surat_jalan_id')->references('id')->on('t_delivery_note')->nullOnDelete();
        });

        Schema::table('t_delivery_note_item', function (Blueprint $table) {
            $table->decimal('qty_dispatched', 15, 3)->default(0)->after('qty')->comment('Qty yang sudah dikeluarkan gudang (realisasi SJ)');
        });
    }

    public function down(): void
    {
        Schema::table('t_stock_movement', function (Blueprint $table) {
            $table->dropForeign(['surat_jalan_id']);
            $table->dropColumn('surat_jalan_id');
        });

        Schema::table('t_delivery_note_item', function (Blueprint $table) {
            $table->dropColumn('qty_dispatched');
        });
    }
};
