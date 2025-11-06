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
        Schema::create('formulations_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('formulations_id');
            $table->string('phase', 3)->nullable();
            $table->unsignedBigInteger('raw_material_detail_id')->nullable();
            $table->string('weighing_qty')->nullable()->nullable();
            $table->string('raw_material_percentage')->nullable(); 
            $table->string('netto')->nullable(); 
            $table->string('unit')->nullable();
            $table->decimal('actual_weighing_qty')->nullable()->comment('Jumlah ditimbang aktual (gr)');
            $table->timestamps();

            $table->foreign('formulations_id')->references('id')->on('formulations')->onDelete('cascade');
            $table->foreign('raw_material_detail_id')->references('id')->on('raw_material_details')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formulations_details');
    }
};
