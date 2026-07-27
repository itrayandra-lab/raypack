<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->decimal('percentage_breakdown', 20, 12)->change();
        });
    }

    public function down(): void
    {
        Schema::table('m_ingredient_inci_map', function (Blueprint $table) {
            $table->decimal('percentage_breakdown', 10, 6)->change();
        });
    }
};
