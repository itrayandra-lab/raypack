<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->foreignId('source_formula_id')
                ->nullable()
                ->after('formula_no')
                ->constrained('t_formula')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('t_formula', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_formula_id');
        });
    }
};
