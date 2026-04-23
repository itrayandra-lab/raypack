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
            // Change from decimal(8,4) to decimal(10,6) for higher precision
            $table->decimal('percentage_breakdown', 10, 6)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            // Revert back to decimal(8,4)
            $table->decimal('percentage_breakdown', 8, 4)->change();
        });
    }
};
