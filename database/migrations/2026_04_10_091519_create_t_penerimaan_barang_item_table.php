<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_penerimaan_barang_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penerimaan_id');
            $table->unsignedBigInteger('ingredient_technical_id');
            $table->decimal('qty', 15, 3);
            $table->unsignedBigInteger('uom_id');
            $table->string('attachment_file')->nullable();
            $table->timestamps();

            $table->foreign('penerimaan_id')->references('id')->on('t_penerimaan_barang')->onDelete('cascade');
            $table->foreign('ingredient_technical_id')->references('id')->on('m_ingredients_technical');
            $table->foreign('uom_id')->references('id')->on('m_uom');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_penerimaan_barang_item');
    }
};
