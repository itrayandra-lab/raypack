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
        Schema::create('t_stability_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stability_id')->constrained('t_stability_headers')->onDelete('cascade');
            $table->date('actual_date')->nullable();
            $table->string('tipe_point')->nullable()->comment('Label tipe point, mis. 1 minggu / 3 bulan');
            $table->integer('tipe_point_weeks')->nullable()->comment('Nilai minggu utk kalkulasi');
            $table->integer('minggu')->nullable()->comment('Minggu ke- hasil hitung');
            $table->string('color')->nullable()->comment('Warna');
            $table->string('odor')->nullable()->comment('Bau');
            $table->string('texture')->nullable()->comment('Tekstur');
            $table->string('ph_result')->nullable()->comment('pH Hasil');
            $table->string('physical_test_result')->nullable()->comment('Hasil Uji Fisik');
            $table->string('suhu')->nullable()->comment('Suhu');
            $table->string('visual_observation_status')->nullable()->comment('Status Observasi Visual');
            $table->string('homogeneity')->nullable()->comment('Homogenitas');
            $table->string('remarks_status')->nullable()->comment('Status Catatan');
            $table->text('remarks')->nullable()->comment('Catatan');
            $table->timestamps();

            $table->index('stability_id');
            $table->index('actual_date');
            $table->index('minggu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_stability_details');
    }
};
