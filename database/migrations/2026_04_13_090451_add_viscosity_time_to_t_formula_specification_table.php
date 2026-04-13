<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_formula_specification', function (Blueprint $table) {
            $table->string('viscosity_time_standard')->nullable()->after('revs_result')->comment('Viscosity Time Standard');
            $table->string('viscosity_time_result')->nullable()->after('viscosity_time_standard')->comment('Viscosity Time Result');
        });
    }

    public function down(): void
    {
        Schema::table('t_formula_specification', function (Blueprint $table) {
            $table->dropColumn(['viscosity_time_standard', 'viscosity_time_result']);
        });
    }
};
