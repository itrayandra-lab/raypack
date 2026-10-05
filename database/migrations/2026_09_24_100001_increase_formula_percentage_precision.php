<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perbesar presisi persentase komposisi formula (dukung nilai sekecil 0.0001)
        Schema::table('t_formula_detail', function (Blueprint $table) {
            $table->decimal('percentage', 10, 4)->change();
            $table->decimal('quantity_weighted', 12, 4)->change();
        });

        Schema::table('t_formula', function (Blueprint $table) {
            $table->decimal('total_percentage', 8, 4)->default(0)->change();
        });

        // Persentase pada cek bahan baku disinkronkan dari formula detail
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->decimal('percentage', 10, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('t_formula_detail', function (Blueprint $table) {
            $table->decimal('percentage', 8, 3)->change();
            $table->decimal('quantity_weighted', 10, 3)->change();
        });

        Schema::table('t_formula', function (Blueprint $table) {
            $table->decimal('total_percentage', 6, 3)->default(0)->change();
        });

        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->decimal('percentage', 8, 3)->change();
        });
    }
};