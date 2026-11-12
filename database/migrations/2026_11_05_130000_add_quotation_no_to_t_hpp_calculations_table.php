<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->string('quotation_no', 30)->nullable()->unique()->after('formula_number');
        });
    }

    public function down(): void
    {
        Schema::table('t_hpp_calculations', function (Blueprint $table) {
            $table->dropUnique(['quotation_no']);
            $table->dropColumn('quotation_no');
        });
    }
};
