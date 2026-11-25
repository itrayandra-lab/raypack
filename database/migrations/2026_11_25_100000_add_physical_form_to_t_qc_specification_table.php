<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_qc_specification', function (Blueprint $table) {
            // Satu kolom untuk: bentuk sediaan (bahan baku, produk jadi), jenis kemasan (bahan pengemas), penampakan (ruahan)
            $table->string('physical_form')->nullable()->after('formula_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_qc_specification', function (Blueprint $table) {
            $table->dropColumn('physical_form');
        });
    }
};
