<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_production_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_id');
            $table->string('batch_no');
            $table->integer('lot_total');
            $table->decimal('qty', 15, 3);
            $table->decimal('qty_produced', 15, 3)->default(0);
            $table->decimal('qty_rejected', 15, 3)->default(0);
            $table->unsignedBigInteger('uom_id');
            $table->date('production_date');
            $table->date('expired_date')->nullable();
            $table->unsignedBigInteger('machine_id');
            $table->enum('status', ['pending', 'in_progress', 'completed', 'rejected'])->default('pending');
            $table->timestamps();

            $table->foreign('production_id')->references('id')->on('t_production')->onDelete('cascade');
            $table->foreign('uom_id')->references('id')->on('m_uom')->onDelete('restrict');
            $table->foreign('machine_id')->references('id')->on('m_resource_machine')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_production_items');
    }
};
