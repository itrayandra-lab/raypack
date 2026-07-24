<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('t_sekunder', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_item_id')->constrained('t_production_items');
            $table->foreignId('filling_id')->nullable()->constrained('t_filling');
            $table->enum('status', ['draft', 'proses', 'selesai'])->default('draft');
            $table->string('jenis_dus')->nullable();
            $table->integer('qty_per_dus')->nullable();
            $table->integer('qty_dikerjakan')->nullable();
            $table->integer('qty_produk_packing')->nullable();
            $table->dateTime('tanggal_mulai')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->string('operator')->nullable();
            $table->text('sample_pertinggal')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('t_sekunder');
    }
};
