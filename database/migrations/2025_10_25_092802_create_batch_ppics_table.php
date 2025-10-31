<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_ppics', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 50)->unique();
            $table->string('po_number', 50)->index();
            $table->string('product_name', 150);
            $table->double('netto')->default(0);
            $table->string('formulation', 50)->index();
            $table->double('po_qty')->default(0);
            $table->double('production_qty')->default(0);
            $table->double('addition')->default(0);
            $table->double('total_production')->default(0);
            $table->unsignedBigInteger('machine_id');
            $table->integer('lot_count')->default(0);
            $table->text('desc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_ppics');
    }
};

