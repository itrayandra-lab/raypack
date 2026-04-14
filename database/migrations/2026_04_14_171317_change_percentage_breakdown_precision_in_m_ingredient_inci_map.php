<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->decimal('percentage_breakdown', 8, 4)->change();
        });
    }

    public function down(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->decimal('percentage_breakdown', 5, 2)->change();
        });
    }
};
