<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_production', function (Blueprint $table) {
            $table->enum('category', ['finished_goods', 'sample'])
                ->default('finished_goods')
                ->after('formula_id');
        });
    }

    public function down(): void
    {
        Schema::table('t_production', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};