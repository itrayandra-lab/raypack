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
        Schema::create('formulations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('company_id');
            $table->string('order');
            $table->string('trial');
            $table->unsignedBigInteger('request_id');
            $table->unsignedBigInteger('sales_id');
            $table->string('phase', 3)->nullable();
            $table->unsignedBigInteger('raw_material_detail_id')->nullable();
            $table->unsignedBigInteger('analyst_id')->nullable();
            $table->unsignedBigInteger('formulator_id')->nullable();
            $table->string('weighing_qty')->nullable()->nullable();
            $table->string('raw_material_percentage')->nullable(); 
            $table->string('formulation_type')->nullable()->index(); //stg, prod
            $table->string('netto')->nullable(); 
            $table->string('unit')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('request_id')->references('id')->on('request_samples')->onDelete('cascade');
            $table->foreign('raw_material_detail_id')->references('id')->on('raw_material_details')->onDelete('cascade');
            $table->foreign('analyst_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('formulator_id')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formulations');
    }
};
