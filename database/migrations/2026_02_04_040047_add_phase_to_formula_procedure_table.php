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
        Schema::table('t_formula_procedure', function (Blueprint $table) {
            $table->string('phase')->nullable()->after('formula_id')->comment('Fase (A, B, C, etc.)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_formula_procedure', function (Blueprint $table) {
            $table->dropColumn('phase');
        });
    }
};
