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
        Schema::create('t_prototype_request', function (Blueprint $table) {
            $table->id();
            $table->string('no_request')->unique();
            $table->string('no_formulasi');
            $table->decimal('netto', 10, 3);
            $table->unsignedBigInteger('satuan_id');
            $table->decimal('quantity', 10, 3);
            $table->string('kemasan')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('status')->default('new');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('satuan_id')->references('id')->on('m_uom');
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_prototype_request');
    }
};
