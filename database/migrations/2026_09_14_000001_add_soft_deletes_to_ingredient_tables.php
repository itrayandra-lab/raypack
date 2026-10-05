<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_ingredient_master', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropUnique('m_ingredients_technical_ingredient_code_unique');
            $table->unique(['ingredient_code', 'deleted_at'], 'm_ingredients_technical_ingredient_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('m_ingredient_master', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropUnique('m_ingredients_technical_ingredient_code_unique');
            $table->unique('ingredient_code', 'm_ingredients_technical_ingredient_code_unique');
        });

        Schema::table('m_ingredients_technical', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};