<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kategori surat jalan pindah dari master Attribute ke Enum
     * (App\Enums\SuratJalanCategory). Kolom category_code menjadi
     * sumber utama; category_id dipertahankan untuk kompatibilitas.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('t_delivery_note', 'category_code')) {
            Schema::table('t_delivery_note', function (Blueprint $table) {
                $table->string('category_code', 10)->nullable()->after('category_id');
            });
        }

        // Backfill dari master attribute
        DB::statement("
            UPDATE t_delivery_note d
            JOIN m_attribute a ON a.id = d.category_id
            SET d.category_code = a.code
            WHERE d.category_code IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('t_delivery_note', function (Blueprint $table) {
            $table->dropColumn('category_code');
        });
    }
};
