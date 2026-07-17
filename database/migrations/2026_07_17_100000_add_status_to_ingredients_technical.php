<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->string('status', 50)->nullable()->after('type_stock');
        });
    }

    public function down(): void
    {
        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
