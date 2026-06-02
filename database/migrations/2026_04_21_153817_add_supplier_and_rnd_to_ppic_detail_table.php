<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            // Supplier yang dipilih PPIC untuk bahan baku ini
            $table->unsignedBigInteger('supplier_id')->nullable()->after('ingredient_master_id');
            // Bahan baku original dari formula (untuk tracking jika diganti)
            $table->unsignedBigInteger('original_ingredient_master_id')->nullable()->after('supplier_id');
            // Status konfirmasi R&D jika bahan baku diganti
            $table->enum('rnd_approval_status', ['pending', 'approved', 'rejected'])->nullable()->after('original_ingredient_master_id');
            $table->text('rnd_approval_note')->nullable()->after('rnd_approval_status');
            $table->unsignedBigInteger('rnd_approved_by')->nullable()->after('rnd_approval_note');
            $table->timestamp('rnd_approved_at')->nullable()->after('rnd_approved_by');

            $table->foreign('supplier_id')->references('id')->on('m_supplier')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropColumn([
                'supplier_id', 'original_ingredient_master_id',
                'rnd_approval_status', 'rnd_approval_note',
                'rnd_approved_by', 'rnd_approved_at',
            ]);
        });
    }
};
