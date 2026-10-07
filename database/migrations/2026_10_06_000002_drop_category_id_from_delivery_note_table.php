<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus category_id: kategori surat jalan sepenuhnya memakai Enum
     * (App\Enums\SuratJalanCategory) via kolom category_code.
     */
    public function up(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->after('po_date');
            $table->foreign('category_id')->references('id')->on('m_attribute')->nullOnDelete();
        });
    }
};
