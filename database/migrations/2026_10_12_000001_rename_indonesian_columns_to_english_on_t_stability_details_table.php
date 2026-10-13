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
        Schema::table('t_stability_details', function (Blueprint $table) {
            $table->renameColumn('tipe_point', 'point_type');
            $table->renameColumn('tipe_point_weeks', 'point_type_weeks');
            $table->renameColumn('minggu', 'week');
            $table->renameColumn('suhu', 'temperature');
        });

        Schema::table('t_stability_details', function (Blueprint $table) {
            $table->renameIndex('t_stability_details_minggu_index', 't_stability_details_week_index');
        });

        Schema::table('t_stability_details', function (Blueprint $table) {
            $table->string('point_type')->nullable()->comment('Point type label, e.g. 1 week / 3 months')->change();
            $table->integer('point_type_weeks')->nullable()->comment('Week value for calculation')->change();
            $table->integer('week')->nullable()->comment('Computed week number')->change();
            $table->string('color')->nullable()->comment('Color')->change();
            $table->string('odor')->nullable()->comment('Odor')->change();
            $table->string('texture')->nullable()->comment('Texture')->change();
            $table->string('ph_result')->nullable()->comment('pH result')->change();
            $table->string('physical_test_result')->nullable()->comment('Physical test result')->change();
            $table->string('temperature')->nullable()->comment('Temperature')->change();
            $table->string('visual_observation_status')->nullable()->comment('Visual observation status')->change();
            $table->string('homogeneity')->nullable()->comment('Homogeneity')->change();
            $table->string('remarks_status')->nullable()->comment('Remarks status')->change();
            $table->text('remarks')->nullable()->comment('Remarks')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('t_stability_details', function (Blueprint $table) {
            $table->renameIndex('t_stability_details_week_index', 't_stability_details_minggu_index');
        });

        Schema::table('t_stability_details', function (Blueprint $table) {
            $table->renameColumn('point_type', 'tipe_point');
            $table->renameColumn('point_type_weeks', 'tipe_point_weeks');
            $table->renameColumn('week', 'minggu');
            $table->renameColumn('temperature', 'suhu');
        });

        Schema::table('t_stability_details', function (Blueprint $table) {
            $table->string('tipe_point')->nullable()->comment('Label tipe point, mis. 1 minggu / 3 bulan')->change();
            $table->integer('tipe_point_weeks')->nullable()->comment('Nilai minggu utk kalkulasi')->change();
            $table->integer('minggu')->nullable()->comment('Minggu ke- hasil hitung')->change();
            $table->string('color')->nullable()->comment('Warna')->change();
            $table->string('odor')->nullable()->comment('Bau')->change();
            $table->string('texture')->nullable()->comment('Tekstur')->change();
            $table->string('ph_result')->nullable()->comment('pH Hasil')->change();
            $table->string('physical_test_result')->nullable()->comment('Hasil Uji Fisik')->change();
            $table->string('suhu')->nullable()->comment('Suhu')->change();
            $table->string('visual_observation_status')->nullable()->comment('Status Observasi Visual')->change();
            $table->string('homogeneity')->nullable()->comment('Homogenitas')->change();
            $table->string('remarks_status')->nullable()->comment('Status Catatan')->change();
            $table->text('remarks')->nullable()->comment('Catatan')->change();
        });
    }
};
