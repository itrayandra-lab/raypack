<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_stock_reserve', function (Blueprint $table) {
            $table->unsignedBigInteger('ppic_packaging_check_id')->nullable()->after('ppic_material_check_id');
            $table->unsignedBigInteger('ppic_packaging_check_detail_id')->nullable()->after('ppic_packaging_check_id');
            $table->index('ppic_packaging_check_id');
            $table->index('ppic_packaging_check_detail_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_stock_reserve', function (Blueprint $table) {
            $table->dropIndex(['ppic_packaging_check_id']);
            $table->dropIndex(['ppic_packaging_check_detail_id']);
            $table->dropColumn('ppic_packaging_check_id');
            $table->dropColumn('ppic_packaging_check_detail_id');
        });
    }
};
