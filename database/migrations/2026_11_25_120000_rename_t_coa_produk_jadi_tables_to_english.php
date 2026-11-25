<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('t_coa_produk_jadi', 't_coa_finished_goods');
        Schema::rename('t_coa_produk_jadi_items', 't_coa_finished_goods_items');
    }

    public function down(): void
    {
        Schema::rename('t_coa_finished_goods_items', 't_coa_produk_jadi_items');
        Schema::rename('t_coa_finished_goods', 't_coa_produk_jadi');
    }
};
