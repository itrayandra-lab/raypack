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
        Schema::table('t_sample_delivery', function (Blueprint $table) {
            $table->boolean('is_approved')->default(false)->after('feedback_by')->comment('Apakah sudah disetujui untuk trial');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_sample_delivery', function (Blueprint $table) {
            $table->dropColumn('is_approved');
        });
    }
};
