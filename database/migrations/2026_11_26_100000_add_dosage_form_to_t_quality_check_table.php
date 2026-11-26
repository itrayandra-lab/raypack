<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_quality_check', function (Blueprint $table) {
            // Bentuk sediaan (checking ruahan): default dari Bentuk di spesifikasi formulasi, tetap bisa diedit.
            $table->string('dosage_form')->nullable()->after('treatment');
        });
    }

    public function down(): void
    {
        Schema::table('t_quality_check', function (Blueprint $table) {
            $table->dropColumn('dosage_form');
        });
    }
};
