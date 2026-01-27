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
        Schema::create('t_formula_specification', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_id')->constrained('t_formula')->onDelete('cascade');
            $table->date('dev_rnd_date')->comment('Tanggal Dev R&D');
            
            $table->string('color')->nullable()->comment('Warna');
            $table->string('odor')->nullable()->comment('Bau');
            $table->string('packaging')->nullable()->comment('Kemasan');
            $table->string('homogeneity')->nullable()->comment('Homogenitas');
            
            $table->string('ph_standard')->nullable()->comment('pH Standar (Target)');
            $table->string('ph_result')->nullable()->comment('pH Hasil (Aktual)');
            
            $table->string('viscosity_standard_rotor')->nullable()->comment('Rotor Standar');
            $table->string('viscosity_result_rotor')->nullable()->comment('Rotor Hasil');
            $table->string('revs_standard')->nullable()->comment('Revs Standar');
            $table->string('revs_result')->nullable()->comment('Revs Hasil');
            $table->string('angle_standard')->nullable()->comment('Angel Standar');
            $table->string('angle_result')->nullable()->comment('Angel Hasil');
            $table->string('range_standard')->nullable()->comment('Range Standar');
            $table->string('range_result')->nullable()->comment('Range Hasil');
            
            $table->string('density_standard')->nullable()->comment('Berat Jenis (BJ) Standar');
            $table->string('density_result')->nullable()->comment('Berat Jenis (BJ) Hasil');
            
            $table->enum('status', ['finish', 'process', 'rejected', 'pending'])->default('process')->comment('Status Pengerjaan');
            $table->text('note')->nullable()->comment('Catatan Tambahan');
            
            $table->timestamps();
            
            $table->index('formula_id');
            $table->index('status');
            $table->index('dev_rnd_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_formula_specification');
    }
};