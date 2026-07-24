<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stock_reserve', function (Blueprint $table) {
            $table->unsignedBigInteger('ppic_material_check_id')->nullable()->after('product_id');
            $table->index('ppic_material_check_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_stock_reserve', function (Blueprint $table) {
            $table->dropIndex(['ppic_material_check_id']);
            $table->dropColumn('ppic_material_check_id');
        });
    }
};
