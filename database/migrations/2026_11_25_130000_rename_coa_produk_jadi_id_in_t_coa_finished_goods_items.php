<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_coa_finished_goods_items', function (Blueprint $table) {
            $table->renameColumn('coa_produk_jadi_id', 'coa_finished_good_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_coa_finished_goods_items', function (Blueprint $table) {
            $table->renameColumn('coa_finished_good_id', 'coa_produk_jadi_id');
        });
    }
};
