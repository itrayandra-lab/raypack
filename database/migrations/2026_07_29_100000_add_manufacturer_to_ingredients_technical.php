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
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->string('manufacturer', 255)->nullable()->after('producer_country')->comment('Nama produsen/manufacturer bahan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropColumn('manufacturer');
        });
    }
};
