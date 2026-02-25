<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            if (Schema::hasColumn('m_ingredient_inci_map', 'supplier_id')) {
                $table->dropForeign(['supplier_id']);
                $table->dropColumn('supplier_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('ingredient_master_id');
        });
    }
};
