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
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->unsignedBigInteger('app_mech_id')->nullable()->after('secondary_pkg_id');
            
            // Re-adding FK if needed later, but for now just the column is enough as per current setup
            // $table->foreign('app_mech_id')->references('id')->on('m_attribute')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_sample_request', function (Blueprint $table) {
            $table->dropColumn('app_mech_id');
        });
    }
};
