<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Step 1: Drop only existing foreign key on items table
        Schema::table('t_penerimaan_barang_item', function (Blueprint $table) {
            $table->dropForeign(['uom_id']);
        });

        // Step 2: Modify header table
        Schema::table('t_penerimaan_barang', function (Blueprint $table) {
            $table->dropColumn('warehouse_id');
            $table->string('destination')->after('id');
            $table->renameColumn('no_penerimaan', 'receipt_number');
            $table->renameColumn('date_in', 'received_date');
            $table->renameColumn('surat_jalan', 'delivery_note');
            $table->renameColumn('nama_pengirim', 'sender_name');
            $table->renameColumn('keterangan', 'notes');
            $table->renameColumn('created_by', 'created_by_id');
            $table->renameColumn('updated_by', 'updated_by_id');
        });

        // Step 3: Rename header table
        Schema::rename('t_penerimaan_barang', 'goods_receipts');

        // Step 4: Modify items table
        Schema::table('t_penerimaan_barang_item', function (Blueprint $table) {
            $table->dropColumn('ingredient_technical_id');
            $table->string('description')->after('penerimaan_id');
            $table->renameColumn('penerimaan_id', 'goods_receipt_id');
            $table->renameColumn('uom_id', 'unit_id');
            $table->renameColumn('attachment_file', 'attachment');
        });

        // Step 5: Rename items table
        Schema::rename('t_penerimaan_barang_item', 'goods_receipt_items');

        // Step 6: Re-add foreign keys
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->foreign('goods_receipt_id')->references('id')->on('goods_receipts')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('m_uom')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->dropForeign(['goods_receipt_id']);
            $table->dropForeign(['unit_id']);
        });

        Schema::rename('goods_receipt_items', 't_penerimaan_barang_item');
        Schema::rename('goods_receipts', 't_penerimaan_barang');

        Schema::table('t_penerimaan_barang', function (Blueprint $table) {
            $table->dropColumn('destination');
            $table->unsignedBigInteger('warehouse_id')->nullable()->after('id');
            $table->renameColumn('receipt_number', 'no_penerimaan');
            $table->renameColumn('received_date', 'date_in');
            $table->renameColumn('delivery_note', 'surat_jalan');
            $table->renameColumn('sender_name', 'nama_pengirim');
            $table->renameColumn('notes', 'keterangan');
            $table->renameColumn('created_by_id', 'created_by');
            $table->renameColumn('updated_by_id', 'updated_by');
        });

        Schema::table('t_penerimaan_barang_item', function (Blueprint $table) {
            $table->dropColumn('description');
            $table->unsignedBigInteger('ingredient_technical_id')->nullable()->after('penerimaan_id');
            $table->renameColumn('goods_receipt_id', 'penerimaan_id');
            $table->renameColumn('unit_id', 'uom_id');
            $table->renameColumn('attachment', 'attachment_file');
            $table->foreign('uom_id')->references('id')->on('m_uom');
        });
    }
};
