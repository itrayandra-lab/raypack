<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->dropColumn('qty_tersedia');
        });
    }

    public function down(): void
    {
        Schema::table('t_ppic_material_check_detail', function (Blueprint $table) {
            $table->decimal('qty_tersedia', 15, 3)->default(0);
        });
    }
};